<?php
$page = $page ?? 'Our Clinics';
$seo = $seo ?? [
    'title'       => 'Our Clinics | Sports Injury & Joint Preservation Clinic – Dr. Ram Sudhan Subramaniyan',
    'description' => 'Visit Dr. Ram Sudhan Subramaniyan at Sports Injury & Joint Preservation Clinic (Irinjalakuda), Marina Hospital (Irinjalakuda), and Ma Care Polyclinic & Diagnostic Centre (Valapad).',
    'robots'      => 'index, follow',
    'canonical'   => base_url('our-clinics'),
];
?>
<?= view('frontend/inc/header') ?>

<style>
.oc-wrapper {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.oc-card {
    background: var(--white-color);
    border-radius: 20px;
    padding: 32px;
    border: 1px solid rgba(122, 8, 33, 0.10);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
}
.oc-flagship-grid {
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    gap: 28px;
    align-items: stretch;
}
.oc-map-frame {
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid rgba(122, 8, 33, 0.14);
    background: var(--secondary-color);
    min-height: 320px;
    height: 100%;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
}
.oc-map-frame iframe {
    width: 100%;
    height: 100%;
    min-height: 320px;
    border: 0;
    display: block;
}
.oc-info-stack {
    display: flex;
    flex-direction: column;
    gap: 14px;
    justify-content: center;
}
.oc-info-box {
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.14);
    border-radius: 16px;
    padding: 18px 20px;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
}
.oc-info-box:hover {
    transform: translateY(-2px);
    border-color: var(--primary-color);
    box-shadow: 0 10px 22px rgba(122, 8, 33, 0.08);
}
.oc-icon-badge {
    width: 48px;
    height: 48px;
    min-width: 48px;
    border-radius: 12px;
    background: var(--primary-color);
    color: var(--white-color);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.oc-icon-badge img {
    width: 22px;
    height: 22px;
    object-fit: contain;
    filter: brightness(0) invert(1);
}
.oc-info-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--primary-color);
    margin-bottom: 4px;
}
.oc-info-text {
    margin: 0;
    font-size: 14px;
    line-height: 1.65;
    color: #2c2624;
}
.oc-info-text a {
    color: #2c2624;
    font-weight: 600;
    transition: color 0.2s ease;
}
.oc-info-text a:hover {
    color: var(--primary-color);
}
.oc-actions-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 6px;
}
.oc-btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 20px;
    border-radius: 999px;
    background: var(--primary-color);
    color: var(--white-color);
    font-size: 13.5px;
    font-weight: 600;
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.oc-btn-primary:hover {
    color: var(--white-color);
    opacity: 0.92;
    transform: translateY(-1px);
}
.oc-btn-secondary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 20px;
    border-radius: 999px;
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.22);
    color: var(--primary-color);
    font-size: 13.5px;
    font-weight: 600;
    transition: background-color 0.2s ease, color 0.2s ease;
}
.oc-btn-secondary:hover {
    background: var(--primary-color);
    color: var(--white-color);
}
.oc-branches-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}
.oc-branch-card {
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.14);
    border-radius: 18px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
}
.oc-branch-card:hover {
    transform: translateY(-3px);
    border-color: var(--primary-color);
    box-shadow: 0 12px 26px rgba(122, 8, 33, 0.10);
}
.oc-branch-header {
    padding: 22px 24px 16px;
}
.oc-branch-pill {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 4px 10px;
    border-radius: 999px;
    background: var(--primary-color);
    color: var(--white-color);
    margin-bottom: 10px;
}
.oc-branch-title {
    font-size: 20px;
    font-weight: 600;
    color: var(--primary-color);
    margin-bottom: 8px;
}
.oc-branch-addr {
    font-size: 14px;
    line-height: 1.65;
    color: var(--text-color);
    margin-bottom: 14px;
}
.oc-branch-map {
    padding: 0 18px 18px;
}
.oc-branch-map .oc-map-frame {
    min-height: 270px;
    height: 270px;
    background: #ffffff;
}
.oc-branch-map .oc-map-frame iframe {
    min-height: 270px;
}
.oc-route-banner {
    background: var(--primary-color);
    color: var(--white-color);
    border-radius: 18px;
    padding: 26px 30px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
}
.oc-route-banner h3 {
    color: var(--white-color);
    font-size: 21px;
    font-weight: 600;
    margin-bottom: 6px;
}
.oc-route-banner p {
    color: rgba(255, 255, 255, 0.88);
    margin: 0;
    font-size: 14px;
    max-width: 680px;
}
@media (max-width: 991px) {
    .oc-flagship-grid,
    .oc-branches-grid {
        grid-template-columns: 1fr;
    }
    .oc-map-frame {
        min-height: 280px;
    }
    .oc-map-frame iframe {
        min-height: 280px;
    }
}
@media (max-width: 575px) {
    .oc-card {
        padding: 20px 16px;
        border-radius: 16px;
    }
    .oc-branch-header {
        padding: 18px 16px 12px;
    }
    .oc-branch-map {
        padding: 0 14px 14px;
    }
    .oc-route-banner {
        padding: 20px 18px;
    }
}
</style>

	<div class="page-header bg-section dark-section">
		<div class="container">
			<div class="row">
				<div class="col-lg-12">
					<!-- Page Header Box Start -->
					<div class="page-header-box">
						<h1 class="text-anime-style-3" data-cursor="-opaque">
                            Our Clinics
                        </h1>
						<nav class="wow fadeInUp">
							<ol class="breadcrumb">
								<li class="breadcrumb-item"><a href="<?= base_url() ?>">home</a></li>
								<li class="breadcrumb-item active" aria-current="page">Our Clinics</li>
							</ol>
						</nav>
					</div>
					<!-- Page Header Box End -->
				</div>
			</div>
		</div>
	</div>

    <!-- Clinics Main Content Start -->
    <div class="main-section">
        <div class="container">
            <div class="inner-section bg-light-gray p-3 p-md-4">
                <div class="oc-wrapper">

                    <!-- Primary Clinic Card -->
                    <section class="oc-card" id="clinic-address">
                        <div class="section-title mb-4">
                            <h3 class="wow fadeInUp">Our Clinics</h3>
                            <h2 class="text-anime-style-3" data-cursor="-opaque">Sports Injury &amp; Joint Preservation Clinic</h2>
                        </div>

                        <div class="oc-flagship-grid">
                            <div class="oc-map-frame wow fadeInUp" data-wow-delay="0.15s">
                                <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d7849.922289844222!2d76.245572!3d10.344992!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ba7f7eec402ff03%3A0xf66bb33a88c3fd51!2sSports%20Injury%20%26%20Joint%20Preservation%20Clinic!5e0!3m2!1sen!2sin!4v1761711249147!5m2!1sen!2sin" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Sports Injury & Joint Preservation Clinic Map"></iframe>
                            </div>

                            <div class="oc-info-stack" id="booking-contact">
                                <div class="oc-info-box wow fadeInUp" data-wow-delay="0.2s">
                                    <div class="oc-icon-badge" aria-hidden="true">
                                        <img src="<?= base_url('public/assets/template/images/icon-location.svg') ?>" alt="">
                                    </div>
                                    <div>
                                        <div class="oc-info-label">Location</div>
                                        <p class="oc-info-text">
                                            Sports Injury &amp; Joint Preservation Clinic<br>
                                            9/38, Pulinchode, PO, Potta - Moonupeedika Rd, near pulinchode bus stop, Pullur, Irinjalakuda, Kerala 680683
                                        </p>
                                    </div>
                                </div>

                                <div class="oc-info-box wow fadeInUp" data-wow-delay="0.3s">
                                    <div class="oc-icon-badge" aria-hidden="true">
                                        <img src="<?= base_url('public/assets/template/images/icon-phone.svg') ?>" alt="">
                                    </div>
                                    <div>
                                        <div class="oc-info-label">Contact Us</div>
                                        <p class="oc-info-text">
                                            <a href="tel:+918129394980">(+91) 812 939 4980</a>
                                        </p>
                                    </div>
                                </div>

                                <div class="oc-info-box wow fadeInUp" data-wow-delay="0.4s">
                                    <div class="oc-icon-badge" aria-hidden="true">
                                        <img src="<?= base_url('public/assets/template/images/icon-mail.svg') ?>" alt="">
                                    </div>
                                    <div>
                                        <div class="oc-info-label">Email</div>
                                        <p class="oc-info-text">
                                            <a href="mailto:info@drsudhanofficial.com">drsudhanofficial.com</a>
                                        </p>
                                    </div>
                                </div>

                                <div class="oc-actions-row wow fadeInUp" data-wow-delay="0.45s">
                                    <a href="https://www.google.com/maps/search/?api=1&query=10.344992,76.245572" target="_blank" rel="noopener" class="oc-btn-primary">
                                        <i class="fa-solid fa-diamond-turn-right"></i> Open in Google Maps
                                    </a>
                                    <a href="<?= base_url('locations') ?>" class="oc-btn-secondary">
                                        <i class="fa-solid fa-route"></i> Interactive Route Finder
                                    </a>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Partner & Consultation Locations -->
                    <section class="oc-card" id="map-directions">
                        <div class="section-title mb-4">
                            <h3 class="wow fadeInUp">Additional Consultation Centres</h3>
                            <h2 class="text-anime-style-3" data-cursor="-opaque">Partner Clinics &amp; Directions</h2>
                        </div>

                        <div class="oc-branches-grid">
                            <!-- Location 2 -->
                            <article class="oc-branch-card wow fadeInUp" data-wow-delay="0.15s">
                                <div class="oc-branch-header">
                                    <span class="oc-branch-pill">Location 2</span>
                                    <h3 class="oc-branch-title">Marina Hospital</h3>
                                    <p class="oc-branch-addr">
                                        Marina Hospital<br>
                                        86X9+2J8, Railway Station Rd, Irinjalakuda, Thrissur, Kerala 680121
                                    </p>
                                    <div class="oc-actions-row">
                                        <a href="https://www.google.com/maps/search/?api=1&query=10.347545,76.219074" target="_blank" rel="noopener" class="oc-btn-primary">
                                            <i class="fa-solid fa-location-arrow"></i> Get Directions
                                        </a>
                                    </div>
                                </div>
                                <div class="oc-branch-map">
                                    <div class="oc-map-frame">
                                        <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d7849.858432683501!2d76.219074!3d10.347545!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ba7f64bfd99f94d%3A0xf406210a8afd02f8!2sMarina%20Hospital!5e0!3m2!1sen!2sin!4v1761711555336!5m2!1sen!2sin" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Marina Hospital Map"></iframe>
                                    </div>
                                </div>
                            </article>

                            <!-- Location 3 -->
                            <article class="oc-branch-card wow fadeInUp" data-wow-delay="0.25s">
                                <div class="oc-branch-header">
                                    <span class="oc-branch-pill">Location 3</span>
                                    <h3 class="oc-branch-title">Ma Care Polyclinic &amp; Diagnostic Centre</h3>
                                    <p class="oc-branch-addr">
                                        Ma Care Polyclinic &amp; Diagnostic Centre<br>
                                        High school Junction, Valapad, Thrissur, Kerala 680567
                                    </p>
                                    <div class="oc-actions-row">
                                        <a href="https://www.google.com/maps/search/?api=1&query=10.398189,76.114868" target="_blank" rel="noopener" class="oc-btn-primary">
                                            <i class="fa-solid fa-location-arrow"></i> Get Directions
                                        </a>
                                    </div>
                                </div>
                                <div class="oc-branch-map">
                                    <div class="oc-map-frame">
                                        <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d7848.588473792829!2d76.114868!3d10.398189!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ba7f49ea81ae5e5%3A0xca80a856863147a0!2sMacare%20Valapad!5e0!3m2!1sen!2sin!4v1761711764966!5m2!1sen!2sin" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Ma Care Polyclinic Valapad Map"></iframe>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>

                    <!-- Route Finder CTA Banner -->
                    <section class="oc-route-banner wow fadeInUp" data-wow-delay="0.2s">
                        <div>
                            <h3>Need Turn-by-Turn Directions from Anywhere in Kerala?</h3>
                            <p>Use our interactive Route Finder to calculate road distances and travel times from airports, railway stations, bus stands, or your current GPS location.</p>
                        </div>
                        <a href="<?= base_url('locations') ?>" class="oc-btn-secondary" style="background:#fff;border-color:#fff;">
                            <i class="fa-solid fa-route"></i> Open Route Finder
                        </a>
                    </section>

                </div>
            </div>
        </div>
    </div>
    <!-- Clinics Main Content End -->

<?= view('frontend/inc/footerLink') ?>

</body>
</html>
