<?php

namespace Canyon\Controllers\Admin;

use Canyon\Core\Controller;
use Canyon\Core\Request;
use Canyon\Core\Security;
use Canyon\Core\Content\ContentModule;
use Canyon\Core\Field\FieldModule;
use Canyon\Core\Taxonomy\TaxonomyModule;
use Canyon\Core\Block\BlockModule;
use Canyon\Core\Search\SearchModule;

/**
 * Admin Controller - Content Management
 *
 * Provides admin UI for managing content, fields, taxonomy, blocks, and search.
 */
class AdminController extends Controller
{
    /**
     * AdminController constructor — gate all routes behind admin auth.
     *
     * The gate terminates the request (flash + redirect); a discarded
     * redirect object would let the action run for guests.
     */
    public function __construct()
    {
        $user = auth();
        if ((int) $user->id === 0) {
            $this->flash('error', 'Please log in to access the admin area.');
            $this->redirect('/login');
        }
        if (!in_array('admin', $user->roles ?? [], true)) {
            $this->flash('error', 'You do not have permission to access the admin area.');
            $this->redirect('/');
        }

        // CSRF: every state-changing request must carry a valid token. The
        // admin views embed Security::csrfField(); reject anything without it.
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array(strtoupper($method), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $token = $_POST[$this->csrfTokenName()] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!$this->verifyCsrf($token)) {
                Security::logEvent('csrf_failure', ['route' => 'admin', 'method' => $method], 'warning');
                $this->unauthorized('Invalid CSRF token');
            }
        }
    }

    /**
     * Dashboard page.
     */
    public function dashboard(Request $request): string
    {
        $contentCount = \Canyon\Core\Database::query('SELECT COUNT(*) as cnt FROM content')[0]['cnt'] ?? 0;
        $fieldsCount = \Canyon\Core\Database::query('SELECT COUNT(*) as cnt FROM fields')[0]['cnt'] ?? 0;
        $vocabCount = \Canyon\Core\Database::query('SELECT COUNT(*) as cnt FROM vocabularies')[0]['cnt'] ?? 0;
        $blocksCount = \Canyon\Core\Database::query('SELECT COUNT(*) as cnt FROM blocks')[0]['cnt'] ?? 0;

        $recentContent = \Canyon\Core\Database::query('SELECT id, title, status, updated_at FROM content ORDER BY updated_at DESC LIMIT 10');

        $statusCounts = \Canyon\Core\Database::query('SELECT status, COUNT(*) as cnt FROM content GROUP BY status');

        return view('admin.dashboard', [
            'stats' => [
                'content' => $contentCount,
                'fields' => $fieldsCount,
                'vocabularies' => $vocabCount,
                'blocks' => $blocksCount,
            ],
            'recentContent' => $recentContent,
            'statusCounts' => $statusCounts,
        ]);
    }

    /**
     * Content list page.
     */
    public function contentList(Request $request): string
    {
        $type = $request->query('type', null);
        $status = $request->query('status', null);
        $search = $request->query('search', null);

        $options = [
            'limit' => 20,
            'offset' => (int)($request->query('page', 1) - 1) * 20,
        ];

        if ($type) $options['type'] = $type;
        if ($status !== null) $options['status'] = (int)$status;
        if ($search) $options['search'] = $search;

        $content = ContentModule::list($options);
        $types = ContentModule::getTypes();

        return view('admin.content.list', [
            'content' => $content,
            'types' => $types,
            'filters' => compact('type', 'status', 'search'),
        ]);
    }

    /**
     * Create content page.
     */
    public function contentCreate(Request $request): string
    {
        $types = ContentModule::getTypes();

        return view('admin.content.create', [
            'types' => $types,
        ]);
    }

    /**
     * Store new content.
     */
    public function contentStore(Request $request): never
    {
        $result = $request->validate([
            'title' => 'required|string|max_length:255',
            'body'  => 'required|string',
            'type'  => 'required|string|max_length:64',
        ]);
        if (!$result['valid']) {
            $this->error('Validation failed: ' . implode('; ', $result['errors']), 422);
        }
        $data = $result['data'];
        $data['status'] = (int) ($request->input('status', 1));

        $slug = ContentModule::slugify($data['title']);
        $data['slug'] = $slug;

        $id = ContentModule::create($data['type'], $data, auth()->id);

        // Index for search
        SearchModule::index('content', $id, [
            'title' => $data['title'],
            'body' => $data['body'],
            'status' => $data['status'],
        ]);

        $this->flash('success', 'Content created successfully.');
        $this->redirect('/admin/content');
    }

    /**
     * Edit content page.
     */
    public function contentEdit(Request $request, int $id): string
    {
        $content = ContentModule::load($id);
        if (!$content) {
            abort(404, 'Content not found');
        }

        $types = ContentModule::getTypes();

        return view('admin.content.edit', [
            'content' => $content,
            'types' => $types,
        ]);
    }

    /**
     * Update content.
     */
    public function contentUpdate(Request $request, int $id): never
    {
        $result = $request->validate([
            'title' => 'required|string|max_length:255',
            'body'  => 'required|string',
        ]);
        if (!$result['valid']) {
            $this->error('Validation failed: ' . implode('; ', $result['errors']), 422);
        }
        $data = $result['data'];
        $data['status'] = (int) ($request->input('status', 1));

        ContentModule::update($id, $data);

        // Update search index
        SearchModule::index('content', $id, [
            'title' => $data['title'],
            'body' => $data['body'],
            'status' => $data['status'],
        ]);

        $this->flash('success', 'Content updated successfully.');
        $this->redirect('/admin/content');
    }

    /**
     * Delete content.
     */
    public function contentDelete(Request $request, int $id): never
    {
        ContentModule::delete($id);
        SearchModule::remove('content', $id);

        $this->flash('success', 'Content deleted successfully.');
        $this->redirect('/admin/content');
    }

    /**
     * Fields management page.
     */
    public function fields(Request $request): string
    {
        $fields = \Canyon\Core\Database::query('SELECT * FROM fields ORDER BY weight, label');
        $types = ContentModule::getTypes();

        return view('admin.fields.index', [
            'fields' => $fields,
            'types' => $types,
        ]);
    }

    /**
     * Create field.
     */
    public function fieldStore(Request $request): never
    {
        $result = $request->validate([
            'name'  => 'required|string|max_length:64',
            'type'  => 'required|string|max_length:64',
            'label' => 'required|string|max_length:255',
        ]);
        if (!$result['valid']) {
            $this->error('Validation failed: ' . implode('; ', $result['errors']), 422);
        }

        FieldModule::createField($result['data']['name'], $result['data']['type'], $result['data']);

        $this->flash('success', 'Field created successfully.');
        $this->redirect('/admin/fields');
    }

    /**
     * Taxonomy management page.
     */
    public function taxonomy(Request $request): string
    {
        $vocabularies = TaxonomyModule::getVocabularies();

        return view('admin.taxonomy.index', [
            'vocabularies' => $vocabularies,
        ]);
    }

    /**
     * Create vocabulary.
     */
    public function vocabularyStore(Request $request): never
    {
        $result = $request->validate([
            'name' => 'required|string|max_length:255',
        ]);
        if (!$result['valid']) {
            $this->error('Validation failed: ' . implode('; ', $result['errors']), 422);
        }

        TaxonomyModule::createVocabulary($result['data']);

        $this->flash('success', 'Vocabulary created successfully.');
        $this->redirect('/admin/taxonomy');
    }

    /**
     * Create term.
     */
    public function termStore(Request $request): never
    {
        $result = $request->validate([
            'vid'  => 'required|string|max_length:64',
            'name' => 'required|string|max_length:255',
        ]);
        if (!$result['valid']) {
            $this->error('Validation failed: ' . implode('; ', $result['errors']), 422);
        }

        TaxonomyModule::createTerm($result['data']['vid'], $result['data']);

        $this->flash('success', 'Term created successfully.');
        $this->redirect('/admin/taxonomy');
    }

    /**
     * Blocks management page.
     */
    public function blocks(Request $request): string
    {
        $blocks = BlockModule::getBlocks();
        $regions = BlockModule::getRegions();

        return view('admin.blocks.index', [
            'blocks' => $blocks,
            'regions' => $regions,
        ]);
    }

    /**
     * Search rebuild page.
     */
    public function searchRebuild(Request $request): string
    {
        $stats = [
            'indexed' => \Canyon\Core\Database::query('SELECT COUNT(*) as cnt FROM search_index')[0]['cnt'] ?? 0,
            'total' => \Canyon\Core\Database::query('SELECT COUNT(*) as cnt FROM content')[0]['cnt'] ?? 0,
        ];

        return view('admin.search.rebuild', [
            'stats' => $stats,
        ]);
    }

    /**
     * Rebuild search index.
     */
    public function searchRebuildRun(Request $request): never
    {
        $count = SearchModule::rebuildIndex();

        $this->flash('success', "Search index rebuilt. {$count} items indexed.");
        $this->redirect('/admin/search/rebuild');
    }
}
