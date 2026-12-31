<?= view('frontend/inc/header') ?>

<style>

</style>

	<div class="page-header bg-section dark-section">
		<div class="container">
			<div class="row">
				<div class="col-lg-12">
					<!-- Page Header Box Start -->
					<div class="page-header-box">
						<h1 class="text-anime-style-3" data-cursor="-opaque"><?=($page ?? '');?>
                         </h1> 
						<nav class="wow fadeInUp">
							<ol class="breadcrumb">
								<li class="breadcrumb-item"><a href="#">home</a></li>
								<li class="breadcrumb-item active" aria-current="page"><?=($subTitle ?? '');?></li>
                     

							</ol>
						</nav>
					</div>
					<!-- Page Header Box End -->
				</div>
			</div>
		</div>
	</div>



    <div class=" p-0 main-section">
    <div class="container">
        <div class="inner-section bg-light-gray">
            <div class="row g-4">
 
            <!-- Sidebar -->
            <div class="col-lg-3 pe-lg-1">
                <div class="page-single-sidebar position-sticky row" >

                   <div class="page-single-category-list wow fadeInUp p-0">
                            <h3>CONTENT </h3>

                        <ul class="list-group p-0" id="serviceList">
                            <?php if(!empty($titleBar)){
                                foreach($titleBar as $index => $otherService){ ?>
                                    
                                    <li class="list-group-item  list-group-item<?= $index ?> ">
                                        <a href="#ser<?=$index?>"
                                           class="service-link d-block py-2 text-decoration-none"
                                           data-index="<?= $index ?>">
                                            <?=$otherService['serviceTitle'];?>
                                        </a>
                                    </li>

                            <?php }} ?>
                        </ul>

                    </div>

                </div>
            </div>

            <!-- Content -->
            <div class="col-lg-9">
                <div class="bg-white p-3 p-lg-5 rounded-4 shadow-sm ">

                    <?php if (!empty($services)) {
                        $isSingleServiceMultiVariant = (count($services) === 1 && count($titleBar) > 1);
                        foreach ($services as $index => $service) {

                            $variants = $service['variants'];
                            $variantLoopIndex = 0;
                    ?>

                     <div <?= !$isSingleServiceMultiVariant ? 'id="ser' . $index . '" data-nav-section' : '' ?> class="case-study-single-content mb-5">

                         <!-- Main Category Title -->
                        <div class="section-title pt-4">
                            <h3 class="wow fadeInUp"><?=$service['mainTitle'] ?? ''?></h3>
                        </div>


                        <?php foreach ($variants as $i => $variant) { ?>

                            <div <?= $isSingleServiceMultiVariant ? 'id="ser' . $variantLoopIndex . '" data-nav-section' : '' ?> class="mb-4 pb-3 border-bottom">

                                <div class="section-title">
                                    <h2 class="wow fadeInUp" style="font-size: 20px;font-weight: 400;"><?=$variant['serviceTitle']?></h2>
                                </div>

                                <?php if (!empty($variant['description'])) { ?>
                                    <div class="mb-3">
                                        <?=$variant['description']?>
                                    </div>
                                <?php } ?>

                                <!-- Images -->
                                <?php if (!empty($variant['subImages'])) { ?>
                                    <div class="row g-3 mb-3">
                                        <?php foreach ($variant['subImages'] as $gallery) {
                                            if (!empty($gallery['image'])) { ?>
                                                <div class="col-12">
                                                    <img src="<?= validImg($gallery['image']) ?>" 
                                                         alt="<?= esc($variant['serviceTitle'] ?? '') ?>"
                                                         class="img-fluid rounded-3 shadow-sm w-100">
                                                </div>
                                        <?php }} ?>
                                    </div>
                                <?php } ?>

                                <!-- Sub Questions under this Main Question -->
                                <?php if (!empty($variant['subQuestions'])) { ?>
                                    <div class="sub-questions-wrapper mt-3 ps-2 ps-md-3 border-start border-2">
                                        <?php foreach ($variant['subQuestions'] as $sqIndex => $subQuestion) { ?>
                                            <div class="sub-question-item mb-4">
                                                <h2 class="accordion-header" id="heading<?=$sqIndex?>" >
                                                    <button class="accordion-button collapsed" type="button"><?= esc($subQuestion['title']) ?></button>
                                                </h2>

                                                <?php if (!empty($subQuestion['description'])) { ?>
                                                    <div class="sub-question-description mb-3">
                                                        <?= $subQuestion['description'] ?>
                                                    </div>
                                                <?php } ?>

                                                <?php if (!empty($subQuestion['images'])) {
                                                    $imgCount = count($subQuestion['images']);
                                                    $colClass = ($imgCount === 1) ? 'col-12' : (($imgCount === 2) ? 'col-12 col-md-6' : 'col-12 col-md-6 col-lg-4');
                                                ?>
                                                    <div class="row g-3">
                                                        <?php foreach ($subQuestion['images'] as $sqImg) {
                                                            if (!empty($sqImg['image'])) {
                                                                $alt = !empty($sqImg['alt_text']) ? $sqImg['alt_text'] : $subQuestion['title'];
                                                        ?>
                                                            <div class="<?= $colClass ?>">
                                                                <figure class="mb-0 bg-light rounded-3 p-2 h-100 border">
                                                                    <img src="<?= validImg($sqImg['image']) ?>"
                                                                         alt="<?= esc($alt) ?>"
                                                                         loading="lazy"
                                                                         class="img-fluid rounded-2 shadow-sm w-100">
                                                                    <?php if (!empty($sqImg['caption'])) { ?>
                                                                        <figcaption class="small text-muted mt-2 mb-0">
                                                                            <?= esc($sqImg['caption']) ?>
                                                                        </figcaption>
                                                                    <?php } ?>
                                                                </figure>
                                                            </div>
                                                        <?php }} ?>
                                                    </div>
                                                <?php } ?>
                                            </div>
                                        <?php } ?>
                                    </div>
                                <?php } ?>

                            </div>

                        <?php $variantLoopIndex++; } ?>

                        <!-- Divider -->
                        <hr class="my-5">

                    </div>

                    <?php } } ?>

                </div>
            </div>
                                                
        </div>
        </div>
    </div>
</div>        
<?= view('frontend/inc/footerLink') ?>
    
</body>
<script>
document.addEventListener("DOMContentLoaded", function () {

    const sections = document.querySelectorAll("[data-nav-section]");
    const navItems = document.querySelectorAll("#serviceList .list-group-item");

    window.addEventListener("scroll", function () {

        let currentIndex = 0;

        sections.forEach((section, index) => {
            const top = section.offsetTop - 200;

            if (window.scrollY >= top) {
                currentIndex = index;
            }
        });

        // remove all active
        navItems.forEach(item => item.classList.remove("active"));

        // add active to current
        if (navItems[currentIndex]) {
            navItems[currentIndex].classList.add("active");
        }

    });

});
</script>

</html>