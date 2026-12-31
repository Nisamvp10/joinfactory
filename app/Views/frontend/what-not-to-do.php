<?php
$page = $page ?? 'What Not To Do';
$seo = $seo ?? [
    'title'       => 'What Not To Do | Patient Library – Sports Injury & Joint Preservation Clinic',
    'description' => 'Essential post-operative safety rules, medication precautions, and risks of online self-diagnosis for orthopaedic and sports injury patients.',
    'robots'      => 'index, follow',
    'canonical'   => base_url('what-not-to-do'),
];
?>
<?= view('frontend/inc/header') ?>

<style>
.wntd-wrapper {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.wntd-card {
    background: var(--white-color);
    border-radius: 20px;
    padding: 32px;
    border: 1px solid rgba(122, 8, 33, 0.10);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
}
.wntd-intro-box {
    background: var(--secondary-color);
    border-left: 4px solid var(--primary-color);
    border-radius: 16px;
    padding: 24px 28px;
}
.wntd-intro-box p {
    margin-bottom: 0;
    color: var(--text-color);
    font-size: 15px;
    line-height: 1.75;
    text-align: justify;
}
.wntd-rules-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-top: 24px;
}
.wntd-rule-card {
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.14);
    border-radius: 16px;
    padding: 22px;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
}
.wntd-rule-card:hover {
    transform: translateY(-3px);
    border-color: var(--primary-color);
    box-shadow: 0 12px 26px rgba(122, 8, 33, 0.10);
}
.wntd-rule-icon {
    width: 46px;
    height: 46px;
    min-width: 46px;
    border-radius: 12px;
    background: var(--primary-color);
    color: var(--white-color);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.wntd-rule-num {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--primary-color);
    margin-bottom: 5px;
}
.wntd-rule-text {
    margin: 0;
    font-size: 14.5px;
    line-height: 1.65;
    color: #2c2624;
    font-weight: 500;
}
.wntd-subhead {
    font-size: 22px;
    font-weight: 600;
    color: var(--primary-color);
    margin-bottom: 10px;
    line-height: 1.35;
}
.wntd-lead {
    font-size: 15px;
    color: var(--text-color);
    margin-bottom: 18px;
    line-height: 1.7;
}
.wntd-benefit-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}
.wntd-benefit-item {
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.12);
    border-radius: 14px;
    padding: 18px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
}
.wntd-benefit-item i {
    color: var(--primary-color);
    font-size: 17px;
    margin-top: 2px;
}
.wntd-benefit-item span {
    font-size: 14px;
    line-height: 1.6;
    color: #2c2624;
}
.wntd-callout {
    background: #ffffff;
    border: 1px solid rgba(122, 8, 33, 0.16);
    border-left: 4px solid var(--primary-color);
    border-radius: 14px;
    padding: 20px 24px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.wntd-callout p {
    margin: 0;
    font-size: 14.5px;
    line-height: 1.75;
    color: var(--text-color);
    text-align: justify;
}
.wntd-risk-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}
.wntd-risk-card {
    background: #ffffff;
    border: 1px solid rgba(122, 8, 33, 0.15);
    border-top: 3px solid var(--primary-color);
    border-radius: 14px;
    padding: 20px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.03);
}
.wntd-risk-badge {
    width: 34px;
    height: 34px;
    min-width: 34px;
    border-radius: 50%;
    background: var(--secondary-color);
    color: var(--primary-color);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 700;
}
.wntd-risk-card p {
    margin: 0;
    font-size: 14px;
    line-height: 1.7;
    color: #2c2624;
}
.wntd-takeaway-banner {
    background: var(--primary-color);
    color: var(--white-color);
    border-radius: 18px;
    padding: 28px 30px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.wntd-takeaway-banner p {
    margin: 0;
    color: rgba(255, 255, 255, 0.92);
    font-size: 14.5px;
    line-height: 1.75;
}
.wntd-takeaway-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 6px;
}
.wntd-btn-light {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 20px;
    border-radius: 999px;
    background: var(--white-color);
    color: var(--primary-color);
    font-size: 13.5px;
    font-weight: 600;
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.wntd-btn-light:hover {
    color: var(--primary-color);
    opacity: 0.92;
    transform: translateY(-1px);
}
.wntd-btn-outline {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 20px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.45);
    color: var(--white-color);
    font-size: 13.5px;
    font-weight: 500;
    transition: background-color 0.2s ease;
}
.wntd-btn-outline:hover {
    color: var(--white-color);
    background: rgba(255, 255, 255, 0.12);
}
@media (max-width: 991px) {
    .wntd-benefit-grid {
        grid-template-columns: 1fr;
    }
    .wntd-rules-grid,
    .wntd-risk-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 575px) {
    .wntd-card {
        padding: 20px 16px;
        border-radius: 16px;
    }
    .wntd-intro-box,
    .wntd-callout,
    .wntd-takeaway-banner {
        padding: 18px;
    }
    .wntd-subhead {
        font-size: 19px;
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
                            What Not To Do
                        </h1>
						<nav class="wow fadeInUp">
							<ol class="breadcrumb">
								<li class="breadcrumb-item"><a href="<?= base_url() ?>">home</a></li>
								<li class="breadcrumb-item active" aria-current="page">What Not To Do</li>
							</ol>
						</nav>
					</div>
					<!-- Page Header Box End -->
				</div>
			</div>
		</div>
	</div>

    <!-- Patient Safety & Guidance Section Start -->
    <div class="main-section p-0">
        <div class="container">
            <div class="inner-section bg-light-gray p-3 p-md-4">
                <div class="wntd-wrapper">

                    <!-- Primary Guidance & 6 Essential Rules -->
                    <section class="wntd-card">
                        <div class="section-title mb-3">
                            <h3 class="wow fadeInUp">Patient Safety Guidelines</h3>
                            <h2 class="text-anime-style-3" data-cursor="-opaque">What Not To Do</h2>
                        </div>

                        <div class="wntd-intro-box wow fadeInUp" data-wow-delay="0.15s">
                            <p>
                                Research is the documented intellect of human evolution and the keystone of rational life that expands the boundaries of human understanding and belief. Research, teaching, service and growth complement one another. Therefore, we envision to provide the best quality of life to the people without pain and suffering by revolutionizing the treatments and techniques in musculoskeletal disorders through research that shall empower mankind across and beyond the limits of theoretical perception.
                            </p>
                        </div>

                        <div class="wntd-rules-grid wow fadeInUp" data-wow-delay="0.25s">
                            <div class="wntd-rule-card">
                                <div class="wntd-rule-icon" aria-hidden="true">
                                    <i class="fa-solid fa-magnifying-glass-minus"></i>
                                </div>
                                <div>
                                    <span class="wntd-rule-num">Guideline 01</span>
                                    <p class="wntd-rule-text">
                                        Never google your symptoms, conditions, your investigations or diagnosis before consulting a doctor.
                                    </p>
                                </div>
                            </div>

                            <div class="wntd-rule-card">
                                <div class="wntd-rule-icon" aria-hidden="true">
                                    <i class="fa-solid fa-kit-medical"></i>
                                </div>
                                <div>
                                    <span class="wntd-rule-num">Guideline 02</span>
                                    <p class="wntd-rule-text">
                                        Never visit a local nursing practitioner for dressing of the surgical wound unless recommended by your consultant.
                                    </p>
                                </div>
                            </div>

                            <div class="wntd-rule-card">
                                <div class="wntd-rule-icon" aria-hidden="true">
                                    <i class="fa-solid fa-pills"></i>
                                </div>
                                <div>
                                    <span class="wntd-rule-num">Guideline 03</span>
                                    <p class="wntd-rule-text">
                                        Never take unprescribed medications or medications given by a local pharmacy even in cases of emergency.
                                    </p>
                                </div>
                            </div>

                            <div class="wntd-rule-card">
                                <div class="wntd-rule-icon" aria-hidden="true">
                                    <i class="fa-solid fa-ban"></i>
                                </div>
                                <div>
                                    <span class="wntd-rule-num">Guideline 04</span>
                                    <p class="wntd-rule-text">
                                        Never open your wound yourself even in case of dire urgency, always visit the nearby hospital. The surgical wound or a dressed wound is always a “NO TOUCH ZONE”
                                    </p>
                                </div>
                            </div>

                            <div class="wntd-rule-card">
                                <div class="wntd-rule-icon" aria-hidden="true">
                                    <i class="fa-solid fa-clock"></i>
                                </div>
                                <div>
                                    <span class="wntd-rule-num">Guideline 05</span>
                                    <p class="wntd-rule-text">
                                        Never miss your routine medications for medical conditions unless specifically instructed.
                                    </p>
                                </div>
                            </div>

                            <div class="wntd-rule-card">
                                <div class="wntd-rule-icon" aria-hidden="true">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                </div>
                                <div>
                                    <span class="wntd-rule-num">Guideline 06</span>
                                    <p class="wntd-rule-text">
                                        Never take medications of other line of practices (Ayurveda, Siddha, Unani, Homeo) together with medications of allopathy or modern medicine.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Consequences of Google Search & Online Self Diagnosis -->
                    <section class="wntd-card">
                        <h4 class="wntd-subhead text-anime-style-3" data-cursor="-opaque">
                            Know The Consequence Of Google Search &amp; Online Self Diagnosis:
                        </h4>
                        <p class="wntd-lead wow fadeInUp" data-wow-delay="0.1s">
                            Online self-diagnosis and virtual health remedies has some benefits such as,
                        </p>

                        <div class="wntd-benefit-grid wow fadeInUp" data-wow-delay="0.2s">
                            <div class="wntd-benefit-item">
                                <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
                                <span>The convenience of not having to schedule an appointment</span>
                            </div>
                            <div class="wntd-benefit-item">
                                <i class="fa-solid fa-road" aria-hidden="true"></i>
                                <span>Saving travel time to the doctor’s office and avoiding waiting rooms and</span>
                            </div>
                            <div class="wntd-benefit-item">
                                <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                                <span>Saves some tip (money) as well.</span>
                            </div>
                        </div>

                        <div class="wntd-callout wow fadeInUp" data-wow-delay="0.25s">
                            <p>
                                However, the key difference of Googling symptoms is that there is no direct communication with a physician when self-diagnosing online.
                            </p>
                            <p>
                                While some people may find that self-diagnosing helps them better explain symptoms to their doctor, others may do so because they believe it offers them more control over their health. Some patients may even fear misdiagnosis or medical errors. However, trying to select credible sources and filter out misinformation can be an overwhelming process. Some information found online has little to no credibility. A study focusing on the spread of fake news on social media found that false information travelled faster and wider than the truth.
                            </p>
                        </div>
                    </section>

                    <!-- The Risk Of Online Self-diagnosis Or Treatment -->
                    <section class="wntd-card">
                        <h4 class="wntd-subhead text-anime-style-3" data-cursor="-opaque">
                            The Risk Of Online Self-diagnosis Or Treatment:
                        </h4>
                        <p class="wntd-lead wow fadeInUp" data-wow-delay="0.1s">
                            The risks of using online health resources include
                        </p>

                        <div class="wntd-risk-grid wow fadeInUp" data-wow-delay="0.2s">
                            <div class="wntd-risk-card">
                                <span class="wntd-risk-badge">1</span>
                                <p>
                                    Increased anxiety and fear. The term cyberchondria can be defined as someone experiencing a high amount of health anxiety from searching symptoms on the internet.
                                </p>
                            </div>

                            <div class="wntd-risk-card">
                                <span class="wntd-risk-badge">2</span>
                                <p>
                                    Self-misdiagnosis is also a danger, especially if doing so means not seeking treatment. For example, if a person confidently self-diagnoses their stomach pains as the stomach flu, they may hesitate to believe their doctor’s diagnosis of appendicitis. Misdiagnoses can even be very serious if it results in failure to detect a possible heart attack, stroke, seizure or tumour.
                                </p>
                            </div>

                            <div class="wntd-risk-card">
                                <span class="wntd-risk-badge">3</span>
                                <p>
                                    It’s possible that the search results could offer accurate answers about the cause of the person’s symptoms. Or the search might erroneously suggest they’re well on their way to an early death.
                                </p>
                            </div>

                            <div class="wntd-risk-card">
                                <span class="wntd-risk-badge">4</span>
                                <p>
                                    Try giving Google a set of symptoms, like shortness of breath, light-headedness, dizziness, increased heart rate, and tingling in hands and legs. (This is what you will likely experience if you engage in hyperventilating for two minutes.) You will get a variety of results from Google from those symptoms.
                                </p>
                            </div>
                        </div>

                        <div class="wntd-takeaway-banner wow fadeInUp" data-wow-delay="0.25s">
                            <p>
                                Many of the search results are very serious. When people performed a Google search for five minutes using these types of symptoms, they felt worse emotionally. They also reported greater health anxiety than people who simply waited for five minutes.
                            </p>
                            <p>
                                The reality is that online self-diagnosis cannot be prevented. But those consulting Dr. Google should be aware of the potential risks, confirm information found online with a health-care provider and ask health-care providers for credible online sources of information about their diagnoses.
                            </p>
                            <div class="wntd-takeaway-actions">
                                <a href="<?= base_url('contact') ?>" class="wntd-btn-light">
                                    <i class="fa-solid fa-user-doctor"></i> Consult Our Clinic
                                </a>
                                <a href="<?= base_url('locations') ?>" class="wntd-btn-outline">
                                    <i class="fa-solid fa-location-dot"></i> Find Nearest Clinic
                                </a>
                            </div>
                        </div>
                    </section>

                </div>
            </div>
        </div>
    </div>
    <!-- Patient Safety & Guidance Section End -->

<?= view('frontend/inc/footerLink') ?>

</body>
</html>
