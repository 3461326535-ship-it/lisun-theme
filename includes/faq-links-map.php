<?php
/**
 * 产品 → FAQ 页映射（第 9 项 FAQPage）
 * 来源：faq_summary.csv（36 个产品，已去重） + unique_faq_links.txt（35 个 FAQ 页）
 * 键：产品着陆页路径（对应 get_permalink 的 path），值：FAQ 新闻页路径数组。
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function lisun_product_faq_map() {
	return array(
		'/products/emi-test-system/emi-test-receiver.html' => array('/news/technology-news/lisun-emi-receiver-emi-9kb-or-emi-9ka-after-sales-questions-answers.html'),
		'/products/emi-and-emc-test-system/surge-generator.html' => array('/news/technology-news/lisun-sg61000-5-surge-generator-after-sales-questions-and-answers.html'),
		'/products/emi-and-emc-test-system/electrostatic-discharge-simulator.html' => array('/news/technology-news/lisun-esd61000-2-esd-simulator-guns-after-sales-questions-and-answers.html'),
		'/products/emi-and-emc-test-system/eft-immunity-measurement.html' => array('/news/technology-news/lisun-eft61000-4-eft-immunity-measurement-after-sales-questions-and-answers.html'),
		'/products/emi-and-emc-test-system/voltage-dips-and-interruptions-generator.html' => array('/news/technology-news/lisun-css61000-11-voltage-dips-and-interruptions-generator-after-sales-questions-and-answers.html'),
		'/products/flame-fire-resistance-test/glow-wire-test-apparatus.html' => array('/news/technology-news/lisunzrs-3hafter-sales-questions-and-answers.html'),
		'/products/flame-fire-resistance-test/needle-flame-test.html' => array('/news/technology-news/lisun-zy-3-needle-flame-test-after-sales-questions-and-answers.html'),
		'/products/flame-fire-resistance-test/horizontal-vertical-flame-tester.html' => array('/news/technology-news/lisun-hvr-ls-horizontal-vertical-flame-tester-after-sales-questions-and-answers.html'),
		'/products/goniophotometer/lm-79-moving-detector-goniophotometer.html' => array('/news/technology-news/lisun-lsg-1890bccd-high-precision-rotation-luminaire-goniospectroradiometer.html'),
		'/products/goniophotometer/high-precision-rotation-luminaire-goniophotometer.html' => array('/news/technology-news/lisun-lsg-1890bccd-high-precision-rotation-luminaire-goniospectroradiometer.html'),
		'/products/goniophotometer/goniophotometer-for-automotive-and-signal-lamps.html' => array('/news/technology-news/lisun-lsg-1950-lsg-1950s-goniophotometer-for-automotive-and-signal-lamps-after-sales-frequently-asked-questions-faq.html'),
		'/products/ip-waterproof-dustproof/waterproof-test.html' => array('/news/technology-news/lisun-jl-12-ip-waterproof-test-equipments-after-sales-questions-and-answers-2.html', '/news/technology-news/lisun-jl-34-ip-waterproof-test-equipments-after-sales-questions-and-answers.html', '/news/technology-news/lisun-jl-56-ip-waterproof-test-equipments-after-sales-questions-and-answers.html', '/news/technology-news/lisun-jl-x-ip-waterproof-test-equipments-after-sales-questions-and-answers.html'),
		'/products/ip-waterproof-dustproof/waterproof-test-chamber.html' => array('/news/technology-news/lisun-jl-34cp-waterproof-test-chamber-after-sales-questions-and-answers.html', '/news/technology-news/lisun-jl-56c-waterproof-test-chamber-after-sales-questions-and-answers.html'),
		'/products/ip-waterproof-dustproof/high-temperature-pressure-jet-waterproof-test-chamber.html' => array('/news/technology-news/lisun-jl-9k1l-high-temperature-pressure-jet-waterproof-test-chamber-after-sales-questions-and-answers.html'),
		'/products/integrating-sphere/high-precision-spectroradiometer-integrating-sphere-system.html' => array('/news/technology-news/lisun-lpce-2lms-9000c-high-precision-spectroradiometer-integrating-sphere-system-after-sales-questions-and-answers.html', '/news/technology-news/lisun-lpce-2lms-9500b-high-precision-spectroradiometer-integrating-sphere-system-after-sales-questions-and-answers.html'),
		'/products/integrating-sphere/integrating-sphere-with-holder-base.html' => array('/news/technology-news/lisun-integrating-spheres-after-sales-frequently-asked-questions-faq.html'),
		'/products/weathering-corrosion-test/uv-aging-test-chamber.html' => array('/news/technology-news/lisun-uv-263ls-uv-aging-test-chamber-after-sales-questions-and-answers.html'),
		'/products/weathering-corrosion-test/ozone-test-chamber.html' => array('/news/technology-news/lisun-otc-150a-ozone-test-chamber-after-sales-questions-and-answers.html'),
		'/products/weathering-corrosion-test/salt-spray-test-machine.html' => array('/news/technology-news/lisun-ywx-q-010-salt-spray-test-salt-spary-chamber-after-sales-questions-and-answers.html'),
		'/products/integrating-sphere/portable-ccd-spectroradiometer.html' => array('/news/technology-news/lisun-new-version-lms-6000-portable-ccd-spectroradiometer-after-sales-questions-and-answers.html'),
		'/products/emi-and-emc-test-system/ring-wave-generator.html' => array('/news/technology-news/lisun-rwg61000-12-ring-wave-generator-after-sales-questions-and-answers.html'),
		'/products/goniophotometer/high-precision-rotation-luminaire-goniospectroradiometer.html' => array('/news/technology-news/lisun-lsg-1890bccd-high-precision-rotation-luminaire-goniospectroradiometer.html'),
		'/products/goniophotometer/goniophotometer-for-traffic-signal-lamps.html' => array('/news/technology-news/lisun-lsg-1950s-goniophotometer-for-traffic-signal-lamps-after-sales-questions-and-answers.html'),
		'/products/goniophotometer/compact-goniophotometer.html' => array('/news/technology-news/lisun-lsg-1200a-compact-goniophotometer-after-sales-questions-and-answers.html'),
		'/products/ip-waterproof-dustproof/dustproof-testing-machine.html' => array('/news/technology-news/lisun-sc-015-dustproof-testing-machine-dust-proof-chamber-after-sales-questions-and-answers.html'),
		'/products/integrating-sphere/integrating-sphere-with-side-assistant-opening.html' => array('/news/technology-news/lisun-integrating-spheres-after-sales-frequently-asked-questions-faq.html'),
		'/products/integrating-sphere/new-design-3m-electric-integrating-sphere.html' => array('/news/technology-news/lisun-integrating-spheres-after-sales-frequently-asked-questions-faq.html'),
		'/products/integrating-sphere/ccd-spectroradiometer.html' => array('/news/technology-news/lisun-lpce-3-ccd-spectroradiometer-integrating-sphere-compact-system-after-sales-questions-and-answers.html'),
		'/products/integrating-sphere/high-precision-ccd-spectroradiometer.html' => array('/news/technology-news/lisun-lpce-2lms-9000c-high-precision-spectroradiometer-integrating-sphere-system-after-sales-questions-and-answers.html'),
		'/products/integrating-sphere/scientific-grade-ccd-spectroradiometer.html' => array('/news/technology-news/lisun-lpce-2lms-9500b-high-precision-spectroradiometer-integrating-sphere-system-after-sales-questions-and-answers.html'),
		'/products/integrating-sphere/ccd-spectroradiometer-integrating-sphere-compact-system.html' => array('/news/technology-news/lisun-lpce-3-ccd-spectroradiometer-integrating-sphere-compact-system-after-sales-questions-and-answers.html'),
		'/products/integrating-sphere/lsrf-3-lamp-start-run-up-time-and-flicker-test-system.html' => array('/news/technology-news/lisun-lsrf-3-lamp-start-run-up-time-and-flicker-test-system-after-sales-questions-and-answers.html'),
		'/products/led-aging-thermal-resistance/led-optical-aging-test-instrument.html' => array('/news/technology-news/lisun-ledlm-80pl-led-optical-aging-test-instrument-after-sales-questions-and-answers.html'),
		'/products/led-aging-thermal-resistance/led-driver-aging-rack.html' => array('/news/technology-news/lisun-ledrack-100w192p-led-driver-aging-test-rack-after-sales-questions-and-answers.html'),
		'/products/led-aging-thermal-resistance/aging-and-life-test-rack.html' => array('/news/technology-news/lisun-sy2036-led-aging-and-life-test-rack-after-sales-questions-and-answers.html'),
		'/products/led-test-instruments/led-power-driver-tester.html' => array('/news/technology-news/lisun-wt2080-led-power-driver-tester-after-sales-questions-and-answers.html'),
	);
}

function lisun_faq_title_map() {
	return array(
		'/news/technology-news/lisun-emi-receiver-emi-9kb-or-emi-9ka-after-sales-questions-answers.html' => 'LISUN EMI Test Receiver EMI-9KC/EMI-9KB/EMI-9KA – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-sg61000-5-surge-generator-after-sales-questions-and-answers.html' => 'LISUN SG61000-5 Surge Generator – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-esd61000-2-esd-simulator-guns-after-sales-questions-and-answers.html' => 'LISUN ESD61000-2 ESD Simulator Guns – After-sales Frequently Asked Questions (FAQ).',
		'/news/technology-news/lisun-eft61000-4-eft-immunity-measurement-after-sales-questions-and-answers.html' => 'LISUN EFT61000-4 EFT Immunity Measurement – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-css61000-11-voltage-dips-and-interruptions-generator-after-sales-questions-and-answers.html' => 'LISUN CSS61000-11 Voltage Dips and Interruptions Generator – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisunzrs-3hafter-sales-questions-and-answers.html' => 'LISUN ZRS-3H Glow-wire Test Apparatus – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-zy-3-needle-flame-test-after-sales-questions-and-answers.html' => 'LISUN ZY-3 Needle Flame Test – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-hvr-ls-horizontal-vertical-flame-tester-after-sales-questions-and-answers.html' => 'LISUN HVR-LS Horizontal Vertical Flame Tester – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-lsg-1890bccd-high-precision-rotation-luminaire-goniospectroradiometer.html' => 'LISUN LSG-6000CCD LM-79 Moving Detector Goniospectroradiometer (Mirror Type C) – After-sales Frequently Asked Questions (FAQ).',
		'/news/technology-news/lisun-lsg-1950-lsg-1950s-goniophotometer-for-automotive-and-signal-lamps-after-sales-frequently-asked-questions-faq.html' => 'LISUN LSG-1950 Goniophotometer for Automotive and Signal Lamps – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-jl-12-ip-waterproof-test-equipments-after-sales-questions-and-answers-2.html' => 'LISUN JL-12 IP Waterproof Test Equipments – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-jl-34-ip-waterproof-test-equipments-after-sales-questions-and-answers.html' => 'LISUN JL-34 IP Waterproof Test Equipments – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-jl-56-ip-waterproof-test-equipments-after-sales-questions-and-answers.html' => 'LISUN JL-56 IP Waterproof Test Equipments – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-jl-x-ip-waterproof-test-equipments-after-sales-questions-and-answers.html' => 'LISUN JL-8 IP Waterproof Test Equipments – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-jl-34cp-waterproof-test-chamber-after-sales-questions-and-answers.html' => 'LISUN JL-34CP Waterproof Test Chamber – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-jl-56c-waterproof-test-chamber-after-sales-questions-and-answers.html' => 'LISUN JL-56CP Waterproof Test Chamber – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-jl-9k1l-high-temperature-pressure-jet-waterproof-test-chamber-after-sales-questions-and-answers.html' => 'LISUN JL-9K1L High Temperature Pressure Jet Waterproof Test Chamber – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-lpce-2lms-9000c-high-precision-spectroradiometer-integrating-sphere-system-after-sales-questions-and-answers.html' => 'LISUN LPCE-2(LMS-9000C) High Precision Spectroradiometer Integrating Sphere System – After-sales Frequently Asked Questions (FAQ).',
		'/news/technology-news/lisun-lpce-2lms-9500b-high-precision-spectroradiometer-integrating-sphere-system-after-sales-questions-and-answers.html' => 'LISUN LPCE-2(LMS-9500C) High Precision Spectroradiometer Integrating Sphere System – After-sales Frequently Asked Questions (FAQ).',
		'/news/technology-news/lisun-lpce-2lms-9000-high-precision-spectroradiometer-integrating-sphere-system-after-sales-questions-and-answers.html' => 'LISUN LPCE-2(LMS-9000B/A) High Precision Spectroradiometer Integrating Sphere System – After-sales Frequently Asked Questions (FAQ).',
		'/news/technology-news/lisun-integrating-spheres-after-sales-frequently-asked-questions-faq.html' => 'LISUN Integrating Sphere – After-sales Frequently Asked Questions (FAQ).',
		'/news/technology-news/lisun-uv-263ls-uv-aging-test-chamber-after-sales-questions-and-answers.html' => 'LISUN UV-263LS UV Aging Test Chamber – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-otc-150a-ozone-test-chamber-after-sales-questions-and-answers.html' => 'LISUN OTC-150A Ozone Test Chamber – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-ywx-q-010-salt-spray-test-salt-spary-chamber-after-sales-questions-and-answers.html' => 'LISUN YWX/Q-010 Salt Spray Test',
		'/news/technology-news/lisun-new-version-lms-6000-portable-ccd-spectroradiometer-after-sales-questions-and-answers.html' => 'LISUN LMS-6000 Portable CCD Spectroradiometer – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-rwg61000-12-ring-wave-generator-after-sales-questions-and-answers.html' => 'LISUN RWG61000-12 Ring Wave Generator – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-lsg-1950s-goniophotometer-for-traffic-signal-lamps-after-sales-questions-and-answers.html' => 'LISUN LSG-1950S Goniophotometer for Traffic Signal Lamps – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-lsg-1200a-compact-goniophotometer-after-sales-questions-and-answers.html' => 'LISUN LSG-1200A Compact Goniophotometer – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-sc-015-dustproof-testing-machine-dust-proof-chamber-after-sales-questions-and-answers.html' => 'LISUN SC-015 Dustproof Testing Machine',
		'/news/technology-news/lisun-lpce-3-ccd-spectroradiometer-integrating-sphere-compact-system-after-sales-questions-and-answers.html' => 'LISUN LPCE-3 (LMS-7000) CCD Spectroradiometer Integrating Sphere Compact System – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-lsrf-3-lamp-start-run-up-time-and-flicker-test-system-after-sales-questions-and-answers.html' => 'LISUN LSRF-3 Lamp Start, Run-up Time and Flicker Test System – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-ledlm-80pl-led-optical-aging-test-instrument-after-sales-questions-and-answers.html' => 'LISUN LEDLM-84PL/LEDLM-80PL LED Optical Aging Test Instrument – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-ledrack-100w192p-led-driver-aging-test-rack-after-sales-questions-and-answers.html' => 'LISUN LEDRACK-100W192P LED Driver Aging Test Rack – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-sy2036-led-aging-and-life-test-rack-after-sales-questions-and-answers.html' => 'LISUN SY2036 LED Aging and Life Test Rack – After-sales Frequently Asked Questions (FAQ)',
		'/news/technology-news/lisun-wt2080-led-power-driver-tester-after-sales-questions-and-answers.html' => 'LISUN LS2090 LED Power Driver Tester – After-sales Frequently Asked Questions (FAQ)',
	);
}
