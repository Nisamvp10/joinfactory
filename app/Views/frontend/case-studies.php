<?= view('frontend/inc/header') ?>

<div class="page-header bg-section dark-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="page-header-box">
                    <h1 class="text-anime-style-3" data-cursor="-opaque"><?= esc(ucwords($page ?? 'Case Studies')) ?></h1>
                    <nav class="wow fadeInUp">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= base_url() ?>">home</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?= esc(ucwords($page ?? 'Case Studies')) ?></li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="main-section">
    <div class="container">
        <div class="inner-section bg-light-gray p-3 p-md-4 p-lg-5 rounded-4">
            <?php if (!empty($blogs)): ?>
                <div class="row g-4">
                    <?php foreach ($blogs as $blog): ?>
                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="case-study-item wow fadeInUp h-100 d-flex flex-column bg-white rounded-4 overflow-hidden shadow-sm">
                                <div class="case-study-image">
                                    <a href="<?= base_url('case-study/' . esc($blog->slug, 'url')) ?>" data-cursor-text="View">
                                        <figure class="image-anime mb-0">
                                            <img src="<?= validImg($blog->image ?? '') ?>" alt="<?= esc($blog->title ?? '') ?>" class="w-100" style="aspect-ratio: 16/10; object-fit: cover;">
                                        </figure>
                                    </a>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                    <div>
                                        <?php if (!empty($blog->type)): ?>
                                            <span class="badge bg-light text-dark border mb-2"><?= esc($blog->type) ?></span>
                                        <?php endif; ?>
                                        <h2 class="h5 mb-2">
                                            <a href="<?= base_url('case-study/' . esc($blog->slug, 'url')) ?>" class="text-decoration-none text-dark">
                                                <?= esc($blog->title ?? '') ?>
                                            </a>
                                        </h2>
                                        <?php if (!empty($blog->short_note)): ?>
                                            <p class="text-muted small mb-3"><?= esc(mb_strimwidth(strip_tags($blog->short_note), 0, 140, '...')) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <a href="<?= base_url('case-study/' . esc($blog->slug, 'url')) ?>" class="btn-default btn-sm">Read More</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white p-5 rounded-4 text-center shadow-sm">
                    <h3 class="h4 mb-2">No Case Studies Available</h3>
                    <p class="text-muted mb-0">Please check back soon for new updates.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= view('frontend/inc/footerLink') ?>
</body>
</html>
