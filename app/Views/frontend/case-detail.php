<?= view('frontend/inc/header') ?>

<style>
.blog-detail-article {
    background: #ffffff;
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.05);
}
.blog-featured-media {
    margin-bottom: 1.75rem;
    border-radius: 16px;
    overflow: hidden;
}
.blog-featured-media img {
    width: 100%;
    max-height: 480px;
    object-fit: cover;
    display: block;
}
.blog-meta-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
}
.blog-type-badge {
    display: inline-block;
    padding: 0.3rem 0.85rem;
    font-size: 0.85rem;
    font-weight: 600;
    border-radius: 999px;
    background: #eef4ff;
    color: #1d4ed8;
}
.blog-short-note {
    font-size: 1.05rem;
    line-height: 1.7;
    color: #4b5563;
    border-left: 4px solid var(--accent-color, #2563eb);
    padding-left: 1rem;
    margin-bottom: 2rem;
}
.blog-rich-content {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.blog-text-block.post-entry {
    margin-bottom: 0;
    color: #1f2937;
    font-size: 1rem;
    line-height: 1.8;
    word-break: break-word;
}
.blog-text-block.post-entry h1,
.blog-text-block.post-entry h2,
.blog-text-block.post-entry h3,
.blog-text-block.post-entry h4,
.blog-text-block.post-entry h5,
.blog-text-block.post-entry h6 {
    color: #111827;
    font-weight: 600;
    line-height: 1.3;
    margin-top: 0.5rem;
    margin-bottom: 0.75rem;
}
.blog-text-block.post-entry h1 { font-size: 2rem; }
.blog-text-block.post-entry h2 { font-size: 1.65rem; }
.blog-text-block.post-entry h3 { font-size: 1.4rem; }
.blog-text-block.post-entry h4 { font-size: 1.2rem; }
.blog-text-block.post-entry h5 { font-size: 1.08rem; }
.blog-text-block.post-entry h6 { font-size: 1rem; }
.blog-text-block.post-entry p {
    margin-bottom: 1rem;
    line-height: 1.8;
}
.blog-text-block.post-entry p:last-child {
    margin-bottom: 0;
}
.blog-text-block.post-entry ul {
    list-style: disc;
    padding-left: 1.5rem;
    margin: 0.75rem 0 1rem;
}
.blog-text-block.post-entry ol {
    list-style: decimal;
    padding-left: 1.5rem;
    margin: 0.75rem 0 1rem;
}
.blog-text-block.post-entry li {
    font-size: 1rem;
    font-weight: 400;
    line-height: 1.7;
    margin-bottom: 0.45rem;
}
.blog-text-block.post-entry a {
    color: var(--accent-color, #2563eb);
    text-decoration: underline;
}
.blog-image-block {
    margin: 0.25rem 0;
    text-align: center;
}
.blog-image-block img {
    display: block;
    width: 100%;
    max-width: 100%;
    height: auto;
    border-radius: 14px;
    object-fit: cover;
}
.blog-image-caption {
    margin-top: 0.6rem;
    font-size: 0.875rem;
    color: #6b7280;
    font-style: italic;
}
.blog-sidebar-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 1.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
    margin-bottom: 1.5rem;
}
.blog-recent-item {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    padding: 0.65rem 0;
    border-bottom: 1px solid #f1f5f9;
}
.blog-recent-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}
.blog-recent-thumb {
    width: 68px;
    height: 54px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
}
.blog-disclaimer-box {
    margin-top: 2rem;
    padding: 1.15rem 1.25rem;
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-left: 4px solid #d97706;
    border-radius: 12px;
}
.blog-disclaimer-box h3 {
    font-size: 1rem;
    font-weight: 600;
    color: #92400e;
    margin-bottom: 0.45rem;
}
.blog-disclaimer-box p {
    font-size: 0.925rem;
    line-height: 1.65;
    color: #78350f;
    margin-bottom: 0;
}
@media (max-width: 991px) {
    .blog-detail-article {
        padding: 1.5rem;
    }
}
@media (max-width: 575px) {
    .blog-detail-article {
        padding: 1.15rem;
        border-radius: 14px;
    }
    .blog-text-block.post-entry h1 { font-size: 1.55rem; }
    .blog-text-block.post-entry h2 { font-size: 1.35rem; }
    .blog-text-block.post-entry h3 { font-size: 1.2rem; }
}
</style>

<div class="page-header bg-section dark-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="page-header-box">
                    <h1 class="text-anime-style-3" data-cursor="-opaque"><?= esc($blogsData['title'] ?: ucwords($page ?? 'Blog')) ?></h1>
                    <nav class="wow fadeInUp">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= base_url() ?>">home</a></li>
                            <li class="breadcrumb-item"><a href="<?= base_url('case-studies') ?>">Blogs</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?= esc($blogsData['title'] ?? '') ?></li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-case-study-single main-section">
    <div class="container">
        <div class="inner-section bg-light-gray p-3 p-md-4 p-lg-5 rounded-4">
            <div class="row g-4">
                <!-- Main Blog Content -->
                <div class="col-lg-8">
                    <article class="blog-detail-article">
                        <?php if (!empty($blogsData['image'])): ?>
                            <div class="blog-featured-media">
                                <img src="<?= validImg($blogsData['image']) ?>" alt="<?= esc($blogsData['title'] ?? '') ?>" class="img-fluid">
                            </div>
                        <?php endif; ?>

                        <div class="blog-meta-bar">
                            <?php if (!empty($blogsData['type'])): ?>
                                <span class="blog-type-badge"><?= esc($blogsData['type']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($blogsData['created_at'])): ?>
                                <span class="text-muted small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= esc(date('F j, Y', strtotime($blogsData['created_at']))) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h2 class="h2 fw-semibold mb-3"><?= esc($blogsData['title'] ?? '') ?></h2>

                        <?php if (!empty($blogsData['note'])): ?>
                            <p class="blog-short-note"><?= esc($blogsData['note']) ?></p>
                        <?php endif; ?>

                        <!-- Ordered Content & Image Blocks -->
                        <div class="blog-rich-content">
                            <?php if (!empty($blogsData['content_blocks'])): ?>
                                <?php foreach ($blogsData['content_blocks'] as $block): ?>
                                    <?php if (($block['block_type'] ?? '') === 'image' && !empty($block['image_path'])): ?>
                                        <figure class="blog-image-block">
                                            <img src="<?= validImg($block['image_path']) ?>"
                                                 alt="<?= esc(!empty($block['content']) ? $block['content'] : ($blogsData['title'] ?? '')) ?>"
                                                 class="img-fluid shadow-sm" loading="lazy">
                                            <?php if (!empty($block['content'])): ?>
                                                <figcaption class="blog-image-caption"><?= esc($block['content']) ?></figcaption>
                                            <?php endif; ?>
                                        </figure>
                                    <?php elseif (($block['block_type'] ?? '') === 'text' && !empty($block['content'])): ?>
                                        <div class="blog-text-block post-entry">
                                            <?= $block['content'] ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php elseif (!empty($blogsData['description'])): ?>
                                <div class="blog-text-block post-entry">
                                    <?= $blogsData['description'] ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($blogsData['disclaimer'])): ?>
                            <aside class="blog-disclaimer-box" aria-label="Disclaimer">
                                <h3>Disclaimer</h3>
                                <p><?= nl2br(esc($blogsData['disclaimer'])) ?></p>
                            </aside>
                        <?php endif; ?>

                        <?php if (!empty($blogsData['points'])): ?>
                            <div class="mt-4 pt-4 border-top">
                                <h3 class="h5 fw-semibold mb-3">Key Highlights</h3>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach ($blogsData['points'] as $pt): ?>
                                        <?php if (!empty($pt['point'])): ?>
                                            <li class="mb-2 d-flex align-items-start gap-2">
                                                <i class="fa-solid fa-circle-check text-primary mt-1"></i>
                                                <span><?= esc($pt['point']) ?></span>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($blogsData['bloggallery'])): ?>
                            <div class="mt-4 pt-4 border-top">
                                <h3 class="h5 fw-semibold mb-3">Gallery</h3>
                                <div class="row g-3">
                                    <?php foreach ($blogsData['bloggallery'] as $gImg): ?>
                                        <?php if (!empty($gImg['image'])): ?>
                                            <div class="col-md-4 col-sm-6 col-12">
                                                <img src="<?= validImg($gImg['image']) ?>" alt="<?= esc($blogsData['title'] ?? '') ?>" class="img-fluid rounded-3 shadow-sm w-100" style="aspect-ratio: 4/3; object-fit: cover;">
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="mt-4 pt-4 border-top">
                            <a href="<?= base_url('blogs') ?>" class="text-decoration-none fw-medium">
                                &larr; Back to All Blogs
                            </a>
                        </div>
                    </article>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <?php if (!empty($recentBlog)): ?>
                        <div class="blog-sidebar-card">
                            <h3 class="h5 fw-semibold mb-3">Recent Blogs</h3>
                            <?php foreach (array_slice($recentBlog, 0, 20) as $rb): ?>
                                <div class="blog-recent-item">
                                    <img src="<?= validImg($rb->image ?? '') ?>" alt="<?= esc($rb->title ?? '') ?>" class="blog-recent-thumb">
                                    <div>
                                        <a href="<?= base_url('blog/' . esc($rb->slug, 'url')) ?>" class="text-decoration-none text-dark fw-medium d-block small">
                                            <?= esc($rb->title ?? '') ?>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty(services())): ?>
                        <div class="blog-sidebar-card">
                            <h3 class="h5 fw-semibold mb-3">Our Services</h3>
                            <!-- <ul class="list-group list-group-flush"> -->
                                <?php 
                                            foreach(services() as $navService) :?>
                                    <div class="blog-recent-item">
                                    <img src="<?= validImg($navService['image'] ?? '') ?>" alt="<?= esc($navService['category'] ?? '') ?>" class="blog-recent-thumb">
                                    <div>
                                        <a href="<?= base_url('services/' . esc($navService['slug'], 'url')) ?>" class="text-decoration-none text-dark fw-medium d-block small">
                                            <?= esc($navService['category'] ?? '') ?>
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <!-- </ul> -->
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?= view('frontend/inc/footerLink') ?>
</body>
</html>
