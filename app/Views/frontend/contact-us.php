<?php
$page = 'Contact Us';
$seo = $seo ?? [
    'title'       => 'Contact Us | Sports Injury & Joint Preservation Clinic – Dr. Ram Sudhan Subramaniyan',
    'description' => 'Get in touch with Dr. Ram Sudhan Subramaniyan for orthopaedic consultations, sports injury care, and joint preservation appointments across Kerala.',
    'robots'      => 'index, follow',
    'canonical'   => base_url('contact'),
];
?>
<?= view('frontend/inc/header') ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jvectormap-next/jquery-jvectormap.css">

<style>
.cu-wrapper {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.cu-card {
    background: var(--white-color);
    border-radius: 20px;
    padding: 32px;
    border: 1px solid rgba(122, 8, 33, 0.10);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
}
.cu-main-grid {
    display: grid;
    grid-template-columns: 1.18fr 0.82fr;
    gap: 32px;
    align-items: start;
}
.cu-form-panel .form-control {
    width: 100%;
    padding: 13px 16px;
    border: 1px solid rgba(122, 8, 33, 0.18);
    border-radius: 12px;
    font-size: 14.5px;
    color: #2c2624;
    background-color: #ffffff;
    box-shadow: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.cu-form-panel .form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(122, 8, 33, 0.10);
    outline: none;
}
.cu-form-panel textarea.form-control {
    min-height: 125px;
    resize: vertical;
}
.cu-social-strip {
    margin-top: 28px;
    padding-top: 22px;
    border-top: 1px solid rgba(122, 8, 33, 0.12);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
}
.cu-social-strip h3 {
    font-size: 18px;
    font-weight: 600;
    color: var(--primary-color);
    margin: 0;
}
.cu-social-links {
    list-style: none;
    display: flex;
    gap: 10px;
    margin: 0;
    padding: 0;
}
.cu-social-links li a {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.18);
    color: var(--primary-color);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    transition: all 0.25s ease;
}
.cu-social-links li a:hover {
    background: var(--primary-color);
    color: var(--white-color);
    border-color: var(--primary-color);
}
.cu-sidebar-card {
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.14);
    border-radius: 18px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.cu-profile-frame {
    border-radius: 14px;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid rgba(122, 8, 33, 0.10);
}
.cu-profile-frame img {
    width: 100%;
    height: auto;
    display: block;
    object-fit: cover;
}
.cu-info-box {
    background: var(--white-color);
    border: 1px solid rgba(122, 8, 33, 0.12);
    border-radius: 14px;
    padding: 15px 16px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    transition: transform 0.2s ease, border-color 0.2s ease;
}
.cu-info-box:hover {
    transform: translateY(-2px);
    border-color: var(--primary-color);
}
.cu-info-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 11px;
    background: var(--primary-color);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.cu-info-icon img {
    width: 20px;
    height: 20px;
    object-fit: contain;
    filter: brightness(0) invert(1);
}
.cu-info-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--primary-color);
    margin-bottom: 3px;
}
.cu-info-value {
    font-size: 13.5px;
    line-height: 1.6;
    color: #2c2624;
    word-break: break-word;
}
.cu-info-value a {
    color: #2c2624;
    font-weight: 600;
}
.cu-info-value a:hover {
    color: var(--primary-color);
}
.cu-map-grid {
    display: grid;
    grid-template-columns: 0.95fr 1.05fr;
    gap: 28px;
    align-items: center;
}
.cu-map-panel {
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.14);
    border-radius: 18px;
    padding: 16px;
}
.cu-map-panel #world-map {
    width: 100%;
    height: 380px;
    position: relative;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
}
.cu-actions-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
}
.cu-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 22px;
    border-radius: 999px;
    background: var(--primary-color);
    color: var(--white-color);
    font-size: 13.5px;
    font-weight: 600;
    transition: opacity 0.2s ease;
}
.cu-btn-primary:hover {
    color: var(--white-color);
    opacity: 0.92;
}
.cu-btn-outline {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 22px;
    border-radius: 999px;
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.22);
    color: var(--primary-color);
    font-size: 13.5px;
    font-weight: 600;
    transition: background-color 0.2s ease, color 0.2s ease;
}
.cu-btn-outline:hover {
    background: var(--primary-color);
    color: var(--white-color);
}
@media (max-width: 991px) {
    .cu-main-grid,
    .cu-map-grid {
        grid-template-columns: 1fr;
    }
    .cu-map-panel #world-map {
        height: 320px;
    }
}
@media (max-width: 575px) {
    .cu-card {
        padding: 20px 16px;
        border-radius: 16px;
    }
    .cu-sidebar-card {
        padding: 16px;
    }
    .cu-map-panel #world-map {
        height: 270px;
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
                            Contact us
                        </h1>
						<nav class="wow fadeInUp">
							<ol class="breadcrumb">
								<li class="breadcrumb-item"><a href="<?= base_url() ?>">home</a></li>
								<li class="breadcrumb-item active" aria-current="page">Contact us</li>
							</ol>
						</nav>
					</div>
					<!-- Page Header Box End -->
				</div>
			</div>
		</div>
	</div>

    <!-- Page Contact Us Start -->
    <div class="contact-section main-section">
        <div class="container">
            <div class="inner-section bg-light-gray p-3 p-md-4">
                <div class="cu-wrapper">

                    <!-- Form & Quick Contact Card -->
                    <section class="cu-card">
                        <div class="cu-main-grid">
                            <div class="cu-form-panel">
                                <div class="section-title mb-4">
                                    <h3 class="text-anime-style-3" data-cursor="-opaque">Get in Touch – We're Here to Help!</h3>
                                    <p class="wow fadeInUp" data-wow-delay="0.2s">
                                        Dr. Ram Sudhan Subramaniyan is a highly respected expert in joint replacement, sports injuries, and musculoskeletal care. Specializing in knee, hip, and shoulder replacement improve their quality of life.
                                    </p>
                                </div>

                                <div class="contact-form">
                                    <form id="contactForm" action="#" method="POST" data-toggle="validator" class="wow fadeInUp">
                                        <div class="row g-3">
                                            <div class="form-group col-md-6">
                                                <input type="text" name="fname" class="form-control" id="fname" placeholder="First Name" required>
                                                <div class="help-block with-errors"></div>
                                            </div>

                                            <div class="form-group col-md-6">
                                                <input type="text" name="lname" class="form-control" id="lname" placeholder="Last Name" required>
                                                <div class="help-block with-errors"></div>
                                            </div>

                                            <div class="form-group col-md-6">
                                                <input type="text" name="phone" class="form-control" id="phone" placeholder="Phone No." required>
                                                <div class="help-block with-errors"></div>
                                            </div>

                                            <div class="form-group col-md-6">
                                                <input type="email" name="email" class="form-control" id="email" placeholder="Email Address" required>
                                                <div class="help-block with-errors"></div>
                                            </div>

                                            <div class="form-group col-md-12">
                                                <textarea name="message" class="form-control" id="message" rows="4" placeholder="Write Message..."></textarea>
                                                <div class="help-block with-errors"></div>
                                            </div>

                                            <div class="col-12 mt-3">
                                                <div class="contact-form-btn">
                                                    <button type="submit" class="btn-default"><span>submit now</span></button>
                                                    <div id="msgSubmit" class="h3 hidden"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>

                                <div class="cu-social-strip">
                                    <h3 class="text-anime-style-3" data-cursor="-opaque">Follow Us</h3>
                                    <ul class="cu-social-links">
                                        <li>
                                            <a href="#" aria-label="Facebook">
                                                <i class="fa-brands fa-facebook-f"></i>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#" aria-label="Instagram">
                                                <i class="fa-brands fa-instagram"></i>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#" aria-label="X Twitter">
                                                <i class="fa-brands fa-x-twitter"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Profile Image & Contact Details Sidebar -->
                            <aside class="cu-sidebar-card">
                                <div class="cu-profile-frame">
                                    <img src="<?= base_url('public/assets/template/images/contact-us.png') ?>" alt="Dr. Ram Sudhan Subramaniyan">
                                </div>

                                <div class="cu-info-box">
                                    <div class="cu-info-icon" aria-hidden="true">
                                        <img src="<?= base_url('public/assets/template/images/icon-phone.svg') ?>" alt="">
                                    </div>
                                    <div>
                                        <div class="cu-info-label">Contact Number</div>
                                        <div class="cu-info-value">
                                            <a href="tel:+918129394980">(+91) 812 939 4980</a>
                                        </div>
                                    </div>
                                </div>

                                <div class="cu-info-box">
                                    <div class="cu-info-icon" aria-hidden="true">
                                        <img src="<?= base_url('public/assets/template/images/icon-mail.svg') ?>" alt="">
                                    </div>
                                    <div>
                                        <div class="cu-info-label">Mail Us</div>
                                        <div class="cu-info-value">
                                            <a href="mailto:info@drsudhanofficial.com">drsudhanofficial.com</a>
                                        </div>
                                    </div>
                                </div>

                                <div class="cu-info-box">
                                    <div class="cu-info-icon" aria-hidden="true">
                                        <img src="<?= base_url('public/assets/template/images/icon-location.svg') ?>" alt="">
                                    </div>
                                    <div>
                                        <div class="cu-info-label">Location</div>
                                        <div class="cu-info-value">
                                            9/38, Pulinchode, PO, Potta - Moonupeedika Rd, near pulinchode bus stop, Pullur, Irinjalakuda, Kerala 680683
                                        </div>
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </section>

                    <!-- Accessibility & Regional Map Card -->
                    <section class="cu-card">
                        <div class="cu-map-grid">
                            <div class="map-content">
                                <div class="section-title mb-0">
                                    <h3 class="wow fadeInUp">Our Location &amp; Accessibility</h3>
                                    <h2 class="text-anime-style-3 mb-3" data-cursor="-opaque">
                                        Accessible Care across locations
                                    </h2>
                                    <p class="wow fadeInUp" data-wow-delay="0.2s" style="text-align:justify;">
                                        Dr.Ram Sudhan Subramaniyan expert orthopaedic care easily accessible to patients from various regions. Whether you're nearby, from another state, or traveling internationally, personalized support and advanced treatment options are available to ensure your journey to recovery is smooth, comfortable, and effective.
                                    </p>
                                </div>

                                <div class="cu-actions-row">
                                    <a href="<?= base_url('locations') ?>" class="cu-btn-primary">
                                        <i class="fa-solid fa-route"></i> Interactive Route Finder
                                    </a>
                                    <a href="<?= base_url('our-clinics') ?>" class="cu-btn-outline">
                                        <i class="fa-solid fa-hospital"></i> View All Clinics
                                    </a>
                                </div>
                            </div>

                            <div class="cu-map-panel">
                                <div id="world-map"></div>
                            </div>
                        </div>
                    </section>

                </div>
            </div>
        </div>
    </div>
    <!-- Page Contact Us End -->

<?= view('frontend/inc/footerLink') ?>

<script src="https://cdn.jsdelivr.net/npm/jvectormap-next/jquery-jvectormap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jvectormap-content/world-mill.js"></script>
<script>
$(function () {
    var markers = [
        {
            latLng: [10.345092167082514, 76.24562584417761],
            name: 'Dr Ram Sudhan Subramaniyan',
            description: 'Sports Injury & Joint Preservation Clinic',
            phone: '+91 812 939 4980',
            logo: '<?= base_url("public/assets/template/images/favicon.png") ?>',
            mapUrl: 'https://maps.google.com/?q=10.345092167082514,76.24562584417761'
        },
        {
            latLng: [10.398373571111666, 76.11489988650658],
            name: 'Ma Care Hospital',
            description: 'Diagnostic Center',
            phone: '+91 703 474 1741',
            logo: '<?= base_url("public/assets/template/images/favicon.png") ?>',
            mapUrl: 'https://maps.google.com/?q=10.398373571111666,76.11489988650658'
        },
        {
            latLng: [10.528554740285465, 76.22640614382127],
            name: 'Atreya Hospital',
            description: 'Best Multi Speciality Hospital in Thrissur',
            phone: '+91 812 939 4980',
            logo: '<?= base_url("public/assets/template/images/favicon.png") ?>',
            mapUrl: 'https://maps.google.com/?q=10.528554740285465,76.22640614382127'
        }
    ];

    var districtLabels = [
        {latLng:[12.4996,74.9869], name:'Kasaragod'},
        {latLng:[11.8745,75.3704], name:'Kannur'},
        {latLng:[11.6854,76.1320], name:'Wayanad'},
        {latLng:[11.2588,75.7804], name:'Kozhikode'},
        {latLng:[11.0510,76.0711], name:'Malappuram'},
        {latLng:[10.7867,76.6548], name:'Palakkad'},
        {latLng:[10.5276,76.2144], name:'Thrissur'},
        {latLng:[9.9816,76.2999], name:'Ernakulam'},
        {latLng:[9.5916,76.5222], name:'Idukki'},
        {latLng:[9.6858,76.5222], name:'Kottayam'},
        {latLng:[9.4981,76.3388], name:'Alappuzha'},
        {latLng:[9.2648,76.7870], name:'Pathanamthitta'},
        {latLng:[8.8932,76.6141], name:'Kollam'},
        {latLng:[8.5241,76.9366], name:'Thiruvananthapuram'}
    ];

    $('#world-map').vectorMap({
        map: 'world_mill',
        backgroundColor: 'transparent',
        zoomOnScroll: false,
        zoomMax: 100,
        zoomMin: 1,
        markers: markers,
        regionStyle: {
            initial: {
                fill: '#e0e0e0',
                stroke: '#ffffff',
                "stroke-width": 0.5
            }
        },
        markerStyle: {
            initial: {
                fill: '#d41a36',
                stroke: '#ffffff',
                "stroke-width": 2,
                r: 8
            }
        },
        onMarkerTipShow: function(event, label, index) {
            var marker = markers[index];
            label.html(
                '<div class="map-tooltip">' +
                    '<div><img src="' + marker.logo + '"></div>' +
                    '<div>' +
                        '<h5>' + marker.name + '</h5>' +
                        '<p>' + marker.description + '</p>' +
                        '<p><strong>' + marker.phone + '</strong></p>' +
                    '</div>' +
                '</div>'
            );
        },
        onMarkerClick: function(event, index) {
            window.open(markers[index].mapUrl, '_blank');
        }
    });

    var mapObject = $('#world-map').vectorMap('get', 'mapObject');

    function showDistrictLabels() {
        $('.district-label').remove();
        districtLabels.forEach(function(item) {
            var point = mapObject.latLngToPoint(item.latLng[0], item.latLng[1]);
            $('#world-map').append(
                '<div class="district-label" style="' +
                'position:absolute;' +
                'left:' + point.x + 'px;' +
                'top:' + (point.y - 20) + 'px;' +
                'transform:translate(-50%,-100%);' +
                'background:#fff;' +
                'padding:2px 5px;' +
                'border-radius:3px;' +
                'font-size:12px;' +
                'font-weight:bold;' +
                'white-space:nowrap;' +
                'pointer-events:none;' +
                'z-index:9999;">' +
                item.name +
                '</div>'
            );
        });
    }

    function hideDistrictLabels() {
        $('.district-label').remove();
    }

    hideDistrictLabels();

    setTimeout(function () {
        mapObject.setFocus({
            lat: 10.8505,
            lng: 76.2711,
            scale: 60,
            animate: true
        });
        setTimeout(function () {
            showDistrictLabels();
        }, 1500);
    }, 5000);

    setInterval(function () {
        var scale = mapObject.scale || 1;
        if (scale >= 40) {
            if ($('.district-label').length === 0) {
                showDistrictLabels();
            }
        } else {
            hideDistrictLabels();
        }
    }, 500);
});
</script>
</body>
</html>
