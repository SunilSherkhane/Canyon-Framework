<?php // resources/views/admin/dashboard.php ?>
<?php $this->layout('layouts/admin'); ?>
<?php $this->section('title', 'Dashboard'); ?>
<?php $this->section('breadcrumb', ''); ?>

<div class="row">
    <!-- KPI Cards -->
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="tile-stats">
            <div class="icon-wrap"><i class="fa fa-file-alt"></i></div>
            <div>
                <div class="count"><?= (int)($stats['content'] ?? 0) ?></div>
                <div class="label">Total Content</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="tile-stats">
            <div class="icon-wrap"><i class="fa fa-list"></i></div>
            <div>
                <div class="count"><?= (int)($stats['fields'] ?? 0) ?></div>
                <div class="label">Custom Fields</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="tile-stats">
            <div class="icon-wrap"><i class="fa fa-tags"></i></div>
            <div>
                <div class="count"><?= (int)($stats['vocabularies'] ?? 0) ?></div>
                <div class="label">Taxonomies</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="tile-stats">
            <div class="icon-wrap"><i class="fa fa-cubes"></i></div>
            <div>
                <div class="count"><?= (int)($stats['blocks'] ?? 0) ?></div>
                <div class="label">Content Blocks</div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Content Table -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3>Recent Content</h3>
                <a href="/admin/content" class="btn btn-ghost btn-sm">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentContent)): ?>
                    <p class="text-muted text-center">No content yet. <a href="/admin/content/create">Create your first item</a>.</p>
                <?php else: ?>
                <div class="table-wrap">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentContent as $item): ?>
                            <tr>
                                <td><?= e($item['title'] ?? '') ?></td>
                                <td>
                                    <?php $s = (int)($item['status'] ?? 0); ?>
                                    <span class="badge <?= $s === 1 ? 'badge-success' : 'badge-neutral' ?>">
                                        <?= $s === 1 ? 'Published' : 'Draft' ?>
                                    </span>
                                </td>
                                <td><?= e($item['updated_at'] ?? '') ?></td>
                                <td>
                                    <a href="/admin/content/<?= (int)$item['id'] ?>/edit" class="btn btn-ghost btn-sm">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3>Content by Status</h3>
            </div>
            <div class="card-body">
                <?php if (empty($statusCounts)): ?>
                    <p class="text-muted">No data available.</p>
                <?php else: ?>
                <ul class="list-unstyled">
                    <?php foreach ($statusCounts as $sc): ?>
                    <li class="mb-2">
                        <span class="badge <?= (int)$sc['status'] === 1 ? 'badge-success' : 'badge-neutral' ?>">
                            <?= (int)$sc['status'] === 1 ? 'Published' : 'Draft' ?>
                        </span>
                        <span class="float-right"><?= (int)$sc['cnt'] ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
