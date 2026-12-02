<?php
/**
 * Plugin Name: CAM Crafts Atlas
 * Description: Editable artisan activity directory with import and a public search endpoint.
 * Version: 1.5.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: cam-crafts-atlas
 */

if (!defined('ABSPATH')) {
	exit;
}

define('CAM_CRAFTS_ATLAS_VERSION', '1.5.0');
define('CAM_CRAFTS_ATLAS_POST_TYPE', 'cam_activity');
define('CAM_CRAFTS_ATLAS_META_PREFIX', '_cam_');
define('CAM_CRAFTS_ATLAS_IMPORT_SOURCE', 'workbook:القائمة بالعربية; French PDF matched by code');

add_action('init', 'cam_crafts_atlas_register_post_type');
function cam_crafts_atlas_register_post_type() {
	register_post_type(CAM_CRAFTS_ATLAS_POST_TYPE, [
		'labels' => [
			'name'          => 'الأنشطة الحرفية',
			'singular_name' => 'نشاط حرفي',
			'add_new_item'  => 'إضافة نشاط حرفي',
			'edit_item'     => 'تعديل النشاط الحرفي',
			'menu_name'     => 'أطلس الحرف',
		],
		'public'             => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'publicly_queryable' => false,
		'exclude_from_search'=> true,
		'has_archive'        => false,
		'rewrite'            => false,
		'menu_icon'          => 'dashicons-hammer',
		'supports'           => ['title', 'editor', 'revisions'],
	]);

	$meta = [
		'activity_code'   => 'string',
		'activity_name_fr'=> 'string',
		'activity_name_en'=> 'string',
		'field_code'      => 'string',
		'sector_code'     => 'string',
		'branch_field'    => 'string',
		'content_fr'      => 'string',
		'content_en'      => 'string',
		'english_translation_source' => 'string',
		'english_translation_review_status' => 'string',
		'content_ar_source' => 'string',
		'content_ar_review_status' => 'string',
		'french_content_source' => 'string',
		'legal_conditions'=> 'string',
		'sort_order'      => 'integer',
		'source_ref'      => 'string',
		'match_status'    => 'string',
	];
	foreach ($meta as $key => $type) {
		register_post_meta(CAM_CRAFTS_ATLAS_POST_TYPE, CAM_CRAFTS_ATLAS_META_PREFIX . $key, [
			'type'              => $type,
			'single'            => true,
			'show_in_rest'      => !in_array($key, ['source_ref', 'match_status'], true),
			'sanitize_callback' => $type === 'integer' ? 'absint' : 'sanitize_textarea_field',
			'auth_callback'     => function ($allowed, $meta_key, $post_id) { return current_user_can('edit_post', $post_id); },
		]);
	}
}

add_action('add_meta_boxes', 'cam_crafts_atlas_add_meta_boxes');
function cam_crafts_atlas_add_meta_boxes() {
	add_meta_box(
		'cam-crafts-atlas-details',
		'بيانات النشاط',
		'cam_crafts_atlas_render_meta_box',
		CAM_CRAFTS_ATLAS_POST_TYPE,
		'normal',
		'high'
	);
}

function cam_crafts_atlas_render_meta_box(WP_Post $post) {
	wp_nonce_field('cam_crafts_atlas_save_meta', 'cam_crafts_atlas_nonce');
	$fields = [
		'activity_code'    => ['رمز النشاط', 'text'],
		'activity_name_fr' => ['اسم النشاط بالفرنسية', 'text'],
		'activity_name_en' => ['Activity name in English', 'text'],
		'field_code'       => ['رمز المجال', 'text'],
		'sector_code'      => ['رمز القطاع', 'text'],
		'branch_field'     => ['الشعبة / المجال', 'text'],
		'content_fr'       => ['الوصف بالفرنسية', 'textarea'],
		'content_en'       => ['Activity description in English', 'textarea'],
		'english_translation_review_status' => ['English translation review status', 'select'],
		'legal_conditions' => ['الشروط القانونية والتنظيمية', 'textarea'],
		'sort_order'       => ['ترتيب العرض', 'number'],
	];
	echo '<div class="cam-atlas-admin-fields">';
	foreach ($fields as $key => $definition) {
		$value = get_post_meta($post->ID, CAM_CRAFTS_ATLAS_META_PREFIX . $key, true);
		$id = 'cam_atlas_' . $key;
		echo '<p><label for="' . esc_attr($id) . '"><strong>' . esc_html($definition[0]) . '</strong></label><br>';
		if ($definition[1] === 'select') {
			$status = get_post_meta($post->ID, CAM_CRAFTS_ATLAS_META_PREFIX . $key, true);
			echo '<select class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr('cam_atlas_' . $key) . '">';
			foreach (['pending' => 'Pending review', 'reviewed' => 'Reviewed'] as $option => $label) {
				echo '<option value="' . esc_attr($option) . '"' . selected($status, $option, false) . '>' . esc_html($label) . '</option>';
			}
			echo '</select>';
		} elseif ($definition[1] === 'textarea') {
			echo '<textarea class="widefat" rows="4" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '">' . esc_textarea($value) . '</textarea>';
		} else {
			echo '<input class="widefat" type="' . esc_attr($definition[1]) . '" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '" value="' . esc_attr($value) . '"' . ($definition[1] === 'number' ? ' min="0" step="1"' : '') . '>';
		}
		echo '</p>';
	}
	echo '<p class="description">يُكتب الوصف العربي في محرر المحتوى أعلاه. لا تُدخل شروطاً قانونية غير مؤكدة.</p>';
	$en_review = get_post_meta($post->ID, CAM_CRAFTS_ATLAS_META_PREFIX . 'english_translation_review_status', true);
	if ($en_review === 'pending') {
		echo '<p class="notice notice-warning inline"><strong>English name and description are machine translated and pending editorial review.</strong></p>';
	}
	$ar_source = get_post_meta($post->ID, CAM_CRAFTS_ATLAS_META_PREFIX . 'content_ar_source', true);
	if ($ar_source === 'french_translation') {
		echo '<p class="notice notice-warning inline"><strong>الوصف العربي مترجم عن الفرنسية ويحتاج إلى مراجعة تحريرية.</strong></p>';
	} elseif ($ar_source === 'arabic_markdown') {
		echo '<p class="description">الوصف العربي مستخرج من نسخة Markdown للـPDF ويحتاج إلى مراجعة النص المستخرج.</p>';
	}
	echo '</div>';
}

add_action('save_post_' . CAM_CRAFTS_ATLAS_POST_TYPE, 'cam_crafts_atlas_save_meta');
function cam_crafts_atlas_save_meta($post_id) {
	if (!isset($_POST['cam_crafts_atlas_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['cam_crafts_atlas_nonce'])), 'cam_crafts_atlas_save_meta')) {
		return;
	}
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}
	if (!current_user_can('edit_post', $post_id)) {
		return;
	}

	$text_fields = ['activity_code', 'activity_name_fr', 'activity_name_en', 'field_code', 'sector_code', 'branch_field', 'content_fr', 'content_en', 'legal_conditions'];
	foreach ($text_fields as $key) {
		$input = 'cam_atlas_' . $key;
		if (!isset($_POST[$input])) {
			continue;
		}
		$value = sanitize_textarea_field(wp_unslash($_POST[$input]));
		if ($key === 'activity_code') {
			$value = trim($value);
		}
		if ($key === 'activity_code' && $value !== '' && !preg_match('/^[\p{L}\p{N}._-]{1,64}$/u', $value)) {
			continue;
		}
		update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . $key, $value);
	}
	if (isset($_POST['cam_atlas_sort_order'])) {
		update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'sort_order', absint(wp_unslash($_POST['cam_atlas_sort_order'])));
	}
	if (isset($_POST['cam_atlas_english_translation_review_status'])) {
		$status = sanitize_key(wp_unslash($_POST['cam_atlas_english_translation_review_status']));
		if (in_array($status, ['pending', 'reviewed'], true)) {
			update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'english_translation_review_status', $status);
		}
	}
}

add_action('admin_menu', 'cam_crafts_atlas_register_import_page');
function cam_crafts_atlas_register_import_page() {
	add_management_page('استيراد أطلس الحرف', 'استيراد أطلس الحرف', 'manage_options', 'cam-crafts-atlas-import', 'cam_crafts_atlas_render_import_page');
}

add_action('admin_enqueue_scripts', 'cam_crafts_atlas_enqueue_import_admin');
function cam_crafts_atlas_enqueue_import_admin($hook) {
	if ($hook !== 'tools_page_cam-crafts-atlas-import') {
		return;
	}
	wp_enqueue_script('cam-crafts-atlas-admin', plugin_dir_url(__FILE__) . 'assets/admin-import.js', [], CAM_CRAFTS_ATLAS_VERSION, true);
	wp_localize_script('cam-crafts-atlas-admin', 'CAMCraftsAtlasAdmin', [
		'ajaxUrl' => admin_url('admin-ajax.php'),
		'nonce'   => wp_create_nonce('cam_crafts_atlas_admin'),
	]);
}

function cam_crafts_atlas_render_import_page() {
	if (!current_user_can('manage_options')) {
		return;
	}
	$audit = cam_crafts_atlas_audit_data();
	echo '<div class="wrap"><h1>استيراد أنشطة أطلس الحرف</h1>';
	echo '<p>يضيف الاستيراد الأنشطة ذات الرموز غير الموجودة ويحافظ على السجلات الموجودة وتعديلاتها. السجلات التي أنشأها المستورد يمكن إرجاعها إلى سلة المهملات، أما السجلات اليدوية فتظل كما هي.</p>';
	$report = cam_crafts_atlas_get_match_report();
	$arabic_matches = absint($report['arabic_content_matches'] ?? 0);
	$translated_matches = absint($report['french_translation_matches'] ?? 0);
	$french_matches = absint($report['french_content_matches'] ?? 0);
	echo '<p>ملف البيانات يحتوي على 338 نشاطاً؛ يتوفر وصف عربي لـ' . esc_html((string) $arabic_matches) . ' نشاطاً، منها ' . esc_html((string) $translated_matches) . ' ترجمة عن الفرنسية معلّمة للمراجعة. يتوفر وصف فرنسي لـ' . esc_html((string) $french_matches) . ' نشاطاً.</p>';
	echo '<h2>مطابقة السجلات</h2><table class="widefat striped" style="max-width:850px"><tbody>';
	$labels = [
		'source_count'       => 'أنشطة في ملف الاستيراد',
		'covered_codes'      => 'رموز المصدر الموجودة في الموقع',
		'missing_codes_count'=> 'رموز مصدر غير موجودة',
		'post_count'         => 'إجمالي سجلات الأطلس النشطة',
		'extra_posts_count'  => 'سجلات إضافية (مكررة أو غير مدرجة بالمصدر)',
		'duplicate_codes_count' => 'رموز مكررة في سجلات الموقع',
		'unknown_posts_count'=> 'سجلات برموز خارج ملف الاستيراد',
		'missing_code_posts_count' => 'سجلات بلا رمز نشاط',
		'resettable_count'   => 'سجلات يمكن إرجاعها إلى سلة المهملات (أضافها المستورد)',
	];
	foreach ($labels as $key => $label) {
		echo '<tr><th scope="row">' . esc_html($label) . '</th><td id="cam-atlas-audit-' . esc_attr($key) . '">' . esc_html((string) ($audit[$key] ?? 0)) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<p>الرموز المكررة: <code id="cam-atlas-duplicate-codes">' . esc_html(implode(', ', $audit['duplicate_codes'] ?? [])) . '</code></p>';
	echo '<p>رموز المصدر غير الموجودة: <code id="cam-atlas-missing-codes">' . esc_html(implode(', ', $audit['missing_codes'] ?? [])) . '</code></p>';
	$unknown_labels = array_map(function ($row) { return '#' . $row['id'] . ' [' . $row['code'] . '] ' . $row['title']; }, $audit['unknown_posts'] ?? []);
	$missing_labels = array_map(function ($row) { return '#' . $row['id'] . ' ' . $row['title']; }, $audit['missing_code_posts'] ?? []);
	echo '<p>سجلات برموز خارج ملف المصدر: <code id="cam-atlas-unknown-posts">' . esc_html(implode(' · ', $unknown_labels) ?: 'لا يوجد') . '</code></p>';
	echo '<p>سجلات بلا رمز نشاط: <code id="cam-atlas-missing-code-posts">' . esc_html(implode(' · ', $missing_labels) ?: 'لا يوجد') . '</code></p>';
	echo '<div class="cam-atlas-import-actions" style="display:flex;gap:12px;align-items:center;margin:18px 0">';
	echo '<button type="button" class="button button-primary" id="cam-atlas-import-start">استيراد الأنشطة</button>';
	$resettable_count = intval($audit['resettable_count'] ?? 0);
	echo '<button type="button" class="button" id="cam-atlas-reset-start"' . ($resettable_count === 0 ? ' disabled' : '') . '>إرجاع سجلات المستورد إلى سلة المهملات (' . $resettable_count . ')</button>';
	echo '</div>';
	echo '<div id="cam-atlas-job" hidden style="max-width:850px;margin:14px 0;padding:14px;background:#fff;border:1px solid #c3c4c7">';
	echo '<p id="cam-atlas-job-status" aria-live="polite">جارٍ التحضير…</p><progress id="cam-atlas-job-progress" aria-label="تقدم العملية" max="100" value="0" style="width:100%"></progress>';
	echo '<p id="cam-atlas-job-count"></p><button type="button" class="button" id="cam-atlas-job-cancel" hidden>إيقاف بعد الدفعة الحالية</button></div><div id="cam-atlas-job-error" class="notice notice-error" hidden><p></p></div></div>';
}

function cam_crafts_atlas_get_source_data() {
	$file = plugin_dir_path(__FILE__) . 'data/activities.json';
	if (!is_readable($file)) {
		return new WP_Error('cam_atlas_missing_data', 'لم يُعثر على ملف البيانات المرفق بالإضافة.');
	}
	$data = json_decode(file_get_contents($file), true);
	if (!is_array($data)) {
		return new WP_Error('cam_atlas_invalid_data', 'ملف الأنشطة ليس JSON صالحاً.');
	}
	return $data;
}

function cam_crafts_atlas_get_sector_lookup() {
	static $lookup = null;
	if ($lookup !== null) {
		return $lookup;
	}
	$lookup = [];
	$file = plugin_dir_path(__FILE__) . 'data/sectors.json';
	if (!is_readable($file)) {
		return $lookup;
	}
	$rows = json_decode(file_get_contents($file), true);
	if (!is_array($rows)) {
		return $lookup;
	}
	foreach ($rows as $row) {
		$field = preg_replace('/^0+/', '', (string) ($row['field_code'] ?? ''));
		$sector = preg_replace('/^0+/', '', (string) ($row['sector_code'] ?? ''));
		$key = sprintf('%02d-%02d', (int) $field, (int) $sector);
		$lookup[$key] = $row;
	}
	return $lookup;
}

function cam_crafts_atlas_get_sector($field_code, $sector_code) {
	$key = sprintf('%02d-%02d', (int) $field_code, (int) $sector_code);
	$lookup = cam_crafts_atlas_get_sector_lookup();
	return $lookup[$key] ?? [];
}

function cam_crafts_atlas_get_match_report() {
	$file = plugin_dir_path(__FILE__) . 'data/match-report.json';
	if (!is_readable($file)) {
		return [];
	}
	$report = json_decode(file_get_contents($file), true);
	return is_array($report) ? $report : [];
}

function cam_crafts_atlas_get_active_statuses() {
	$statuses = get_post_stati([], 'names');
	return array_values(array_diff($statuses, ['trash', 'auto-draft', 'inherit']));
}

function cam_crafts_atlas_get_activity_posts($args = []) {
	$defaults = [
		'post_type'              => CAM_CRAFTS_ATLAS_POST_TYPE,
		'post_status'            => cam_crafts_atlas_get_active_statuses(),
		'posts_per_page'         => -1,
		'fields'                 => 'ids',
		'orderby'                => 'ID',
		'order'                  => 'ASC',
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => false,
	];
	return get_posts(array_merge($defaults, $args));
}

function cam_crafts_atlas_audit_data() {
	$data = cam_crafts_atlas_get_source_data();
	if (is_wp_error($data)) {
		return ['error' => $data->get_error_message()];
	}
	$source_codes = [];
	foreach ($data as $row) {
		$code = trim(sanitize_text_field($row['activity_code'] ?? ''));
		if ($code !== '') {
			$source_codes[$code] = true;
		}
	}
	$post_ids = cam_crafts_atlas_get_activity_posts();
	$code_counts = [];
	$imported_count = 0;
	$missing_code_posts = [];
	$unknown_posts = [];
	foreach ($post_ids as $post_id) {
		$code = trim((string) get_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'activity_code', true));
		if ($code === '') {
			$missing_code_posts[] = ['id' => $post_id, 'title' => get_the_title($post_id)];
		} else {
			$code_counts[$code] = ($code_counts[$code] ?? 0) + 1;
			if (!isset($source_codes[$code])) {
				$unknown_posts[] = ['id' => $post_id, 'code' => $code, 'title' => get_the_title($post_id)];
			}
		}
		$imported_marker = get_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'imported_by_plugin', true) === '1';
		$legacy_import_marker = get_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'source_ref', true) === CAM_CRAFTS_ATLAS_IMPORT_SOURCE
			&& $code !== '' && isset($source_codes[$code]);
		if ($imported_marker || $legacy_import_marker) {
			$imported_count++;
		}
	}
	$covered_codes = 0;
	$missing_codes = [];
	foreach (array_keys($source_codes) as $code) {
		if (!empty($code_counts[$code])) {
			$covered_codes++;
		} else {
			$missing_codes[] = $code;
		}
	}
	$duplicate_codes = [];
	foreach ($code_counts as $code => $count) {
		if ($count > 1) {
			$duplicate_codes[] = $code . ' (' . $count . ')';
		}
	}
	return [
		'source_count'          => count($data),
		'source_unique_codes'   => count($source_codes),
		'covered_codes'         => $covered_codes,
		'missing_codes'         => $missing_codes,
		'missing_codes_count'   => count($missing_codes),
		'post_count'            => count($post_ids),
		'extra_posts_count'     => max(0, count($post_ids) - $covered_codes),
		'duplicate_codes'       => $duplicate_codes,
		'duplicate_codes_count' => count($duplicate_codes),
		'unknown_posts_count'   => count($unknown_posts),
		'unknown_posts'         => $unknown_posts,
		'missing_code_posts_count' => count($missing_code_posts),
		'missing_code_posts'    => $missing_code_posts,
		'resettable_count'      => $imported_count,
	];
}

add_action('wp_ajax_cam_crafts_atlas_start_job', 'cam_crafts_atlas_start_job');
function cam_crafts_atlas_start_job() {
	cam_crafts_atlas_check_admin_ajax();
	$operation = sanitize_key(wp_unslash($_POST['operation'] ?? ''));
	if (!in_array($operation, ['import', 'reset'], true)) {
		wp_send_json_error(['message' => 'عملية غير معروفة.'], 400);
	}
	if ($operation === 'import') {
		$queue = cam_crafts_atlas_get_source_data();
		if (is_wp_error($queue)) {
			wp_send_json_error(['message' => $queue->get_error_message()], 500);
		}
	} else {
		$queue = cam_crafts_atlas_get_resettable_posts();
	}
	$job_id = wp_generate_uuid4();
	$job = [
		'owner'     => get_current_user_id(),
		'operation' => $operation,
		'queue'     => array_values($queue),
		'index'     => 0,
		'created'   => 0,
		'updated'   => 0,
		'skipped'   => 0,
		'duplicates'=> 0,
		'failed'    => 0,
		'errors'    => [],
	];
	set_transient(cam_crafts_atlas_job_key($job_id), $job, HOUR_IN_SECONDS);
	wp_send_json_success(['job_id' => $job_id, 'total' => count($job['queue']), 'operation' => $operation]);
}

add_action('wp_ajax_cam_crafts_atlas_process_batch', 'cam_crafts_atlas_process_batch');
function cam_crafts_atlas_process_batch() {
	cam_crafts_atlas_check_admin_ajax();
	$job_id = sanitize_text_field(wp_unslash($_POST['job_id'] ?? ''));
	$key = cam_crafts_atlas_job_key($job_id);
	$job = get_transient($key);
	if (!$job || (int) $job['owner'] !== get_current_user_id()) {
		wp_send_json_error(['message' => 'انتهت صلاحية عملية الاستيراد؛ ابدأ العملية من جديد.'], 410);
	}
	$batch_size = 20;
	$batch = array_slice($job['queue'], $job['index'], $batch_size);
	foreach ($batch as $entry) {
		if ($job['operation'] === 'reset') {
			$post_id = absint($entry);
			if (get_post($post_id) && wp_trash_post($post_id)) {
				$job['created']++;
			} else {
				$job['failed']++;
				$job['errors'][] = 'تعذر نقل السجل رقم ' . $post_id . ' إلى سلة المهملات.';
			}
		} else {
			cam_crafts_atlas_import_one($entry, $job);
		}
		$job['index']++;
	}
	$total = count($job['queue']);
	$complete = $job['index'] >= $total;
	$result = [
		'complete'  => $complete,
		'processed' => $job['index'],
		'total'     => $total,
		'created'   => $job['created'],
		'updated'   => $job['updated'],
		'skipped'   => $job['skipped'],
		'duplicates'=> $job['duplicates'],
		'failed'    => $job['failed'],
		'errors'    => array_slice($job['errors'], 0, 10),
	];
	if ($complete) {
		delete_transient($key);
		$result['audit'] = cam_crafts_atlas_audit_data();
	} else {
		set_transient($key, $job, HOUR_IN_SECONDS);
	}
	wp_send_json_success($result);
}

add_action('wp_ajax_cam_crafts_atlas_cancel_job', 'cam_crafts_atlas_cancel_job');
function cam_crafts_atlas_cancel_job() {
	cam_crafts_atlas_check_admin_ajax();
	$job_id = sanitize_text_field(wp_unslash($_POST['job_id'] ?? ''));
	$key = cam_crafts_atlas_job_key($job_id);
	$job = get_transient($key);
	if (!$job || (int) $job['owner'] !== get_current_user_id()) {
		wp_send_json_error(['message' => 'انتهت صلاحية العملية أو اكتملت بالفعل.'], 410);
	}
	delete_transient($key);
	wp_send_json_success(['audit' => cam_crafts_atlas_audit_data()]);
}

function cam_crafts_atlas_check_admin_ajax() {
	check_ajax_referer('cam_crafts_atlas_admin', 'nonce');
	if (!current_user_can('manage_options')) {
		wp_send_json_error(['message' => 'ليست لديك صلاحية إدارة هذا الاستيراد.'], 403);
	}
}

function cam_crafts_atlas_job_key($job_id) {
	return 'cam_atlas_job_' . get_current_user_id() . '_' . sanitize_key($job_id);
}

function cam_crafts_atlas_get_resettable_posts() {
	$candidates = cam_crafts_atlas_get_activity_posts([
		'meta_query' => [
			'relation' => 'OR',
			[
				'key'     => CAM_CRAFTS_ATLAS_META_PREFIX . 'imported_by_plugin',
				'value'   => '1',
				'compare' => '=',
			],
			[
				'key'     => CAM_CRAFTS_ATLAS_META_PREFIX . 'source_ref',
				'value'   => CAM_CRAFTS_ATLAS_IMPORT_SOURCE,
				'compare' => '=',
			],
		],
	]);
	$data = cam_crafts_atlas_get_source_data();
	$source_codes = [];
	if (!is_wp_error($data)) {
		foreach ($data as $row) {
			$code = trim(sanitize_text_field($row['activity_code'] ?? ''));
			if ($code !== '') {
				$source_codes[$code] = true;
			}
		}
	}
	return array_values(array_filter($candidates, function ($post_id) use ($source_codes) {
		if (get_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'imported_by_plugin', true) === '1') {
			return true;
		}
		$code = trim((string) get_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'activity_code', true));
		return $code !== ''
			&& isset($source_codes[$code])
			&& get_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'source_ref', true) === CAM_CRAFTS_ATLAS_IMPORT_SOURCE;
	}));
}

function cam_crafts_atlas_find_posts_by_code($code) {
	return cam_crafts_atlas_get_activity_posts([
		'posts_per_page' => -1,
		'meta_key'       => CAM_CRAFTS_ATLAS_META_PREFIX . 'activity_code',
		'meta_value'     => $code,
	]);
}

function cam_crafts_atlas_import_one($row, &$job) {
	$code = trim(sanitize_text_field($row['activity_code'] ?? ''));
	$name = sanitize_text_field($row['activity_name'] ?? '');
	if (!preg_match('/^(\d{2})-(\d{2})-(\d{3})$/', $code, $code_parts) || $name === '') {
		$job['failed']++;
		$job['errors'][] = 'تم تجاوز سجل لا يحتوي على رمز أو اسم.';
		return;
	}
	$existing = cam_crafts_atlas_find_posts_by_code($code);
	if ($existing) {
		if (count($existing) > 1) {
			$job['skipped']++;
			$job['duplicates']++;
			$job['errors'][] = 'الرمز ' . $code . ' موجود أكثر من مرة (' . count($existing) . ').';
			return;
		}
		$changed = cam_crafts_atlas_backfill_activity($existing[0], $row, $code_parts);
		if ($changed) {
			$job['updated']++;
		} else {
			$job['skipped']++;
		}
		return;
	}
	$sector = cam_crafts_atlas_get_sector($code_parts[1], $code_parts[2]);
	$post_id = wp_insert_post([
		'post_type'    => CAM_CRAFTS_ATLAS_POST_TYPE,
		'post_status'  => 'publish',
		'post_title'   => $name,
		'post_content' => wp_kses_post($row['content_ar'] ?? ''),
		'post_name'    => sanitize_title($code),
	], true);
	if (is_wp_error($post_id)) {
		$job['failed']++;
		$job['errors'][] = 'تعذر استيراد الرمز ' . $code . ': ' . $post_id->get_error_message();
		return;
	}
	$keys = ['activity_code', 'activity_name_fr', 'activity_name_en', 'content_fr', 'content_en', 'english_translation_source', 'english_translation_review_status', 'legal_conditions', 'sort_order', 'source_ref', 'match_status', 'content_ar_source', 'content_ar_review_status', 'french_content_source'];
	foreach ($keys as $key) {
		if (array_key_exists($key, $row)) {
			$value = $key === 'sort_order' ? absint($row[$key]) : sanitize_textarea_field((string) ($row[$key] ?? ''));
			update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . $key, $value);
		}
	}
	update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'field_code', $code_parts[1]);
	update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'sector_code', $code_parts[2]);
	update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'branch_field', sanitize_text_field($sector['sector_name_ar'] ?? ''));
	update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . 'imported_by_plugin', '1');
	$job['created']++;
}

function cam_crafts_atlas_backfill_activity($post_id, $row, $code_parts) {
	$changed = false;
	$content_ar = trim((string) get_post_field('post_content', $post_id));
	$source_content_ar = trim((string) ($row['content_ar'] ?? ''));
	if ($content_ar === '' && $source_content_ar !== '') {
		wp_update_post(['ID' => $post_id, 'post_content' => wp_kses_post($source_content_ar)]);
		foreach (['content_ar_source', 'content_ar_review_status'] as $source_key) {
			if (!empty($row[$source_key])) {
				update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . $source_key, sanitize_key($row[$source_key]));
			}
		}
		$changed = true;
	}
	$sector = cam_crafts_atlas_get_sector($code_parts[1], $code_parts[2]);
	$values = [
		'field_code'       => $code_parts[1],
		'sector_code'      => $code_parts[2],
		'activity_name_fr' => $row['activity_name_fr'] ?? '',
		'activity_name_en' => $row['activity_name_en'] ?? '',
		'branch_field'     => $sector['sector_name_ar'] ?? '',
		'content_fr'       => $row['content_fr'] ?? '',
		'content_en'       => $row['content_en'] ?? '',
		'english_translation_source' => $row['english_translation_source'] ?? '',
		'english_translation_review_status' => $row['english_translation_review_status'] ?? '',
		'french_content_source' => $row['french_content_source'] ?? '',
		'legal_conditions' => $row['legal_conditions'] ?? '',
		'sort_order'       => absint($row['sort_order'] ?? 0),
	];
	foreach ($values as $key => $value) {
		$current = get_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . $key, true);
		if (trim((string) $current) !== '' || trim((string) $value) === '') {
			continue;
		}
		update_post_meta($post_id, CAM_CRAFTS_ATLAS_META_PREFIX . $key, $key === 'sort_order' ? absint($value) : sanitize_textarea_field((string) $value));
		$changed = true;
	}
	return $changed;
}

add_action('rest_api_init', 'cam_crafts_atlas_register_routes');
function cam_crafts_atlas_register_routes() {
	register_rest_route('cam/v1', '/activities', [
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'cam_crafts_atlas_get_activities',
		'permission_callback' => '__return_true',
		'args'                => [
			'name'     => ['sanitize_callback' => 'sanitize_text_field'],
			'q'        => ['sanitize_callback' => 'sanitize_text_field'],
			'page'     => ['default' => 1, 'sanitize_callback' => 'absint'],
			'per_page' => ['default' => 12, 'sanitize_callback' => 'absint'],
		],
	]);
}

function cam_crafts_atlas_get_activities(WP_REST_Request $request) {
	$posts = get_posts([
		'post_type'      => CAM_CRAFTS_ATLAS_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'meta_value_num',
		'meta_key'       => CAM_CRAFTS_ATLAS_META_PREFIX . 'sort_order',
		'order'          => 'ASC',
	]);
	$items = [];
	$name_query = trim((string) $request->get_param('name'));
	$keyword_query = trim((string) $request->get_param('q'));
	foreach ($posts as $post) {
		$item = cam_crafts_atlas_format_item($post);
		if ($name_query !== '' && !cam_crafts_atlas_contains($item['activity_name'] . ' ' . $item['activity_name_fr'] . ' ' . $item['activity_name_en'], $name_query)) {
			continue;
		}
		$searchable = implode(' ', [
			$item['activity_code'], $item['activity_name'], $item['activity_name_fr'], $item['activity_name_en'],
			$item['branch_field'], $item['content_ar'], $item['content_fr'], $item['content_en'], $item['legal_conditions'],
		]);
		if ($keyword_query !== '' && !cam_crafts_atlas_contains($searchable, $keyword_query)) {
			continue;
		}
		$items[] = $item;
	}

	$total = count($items);
	$page = max(1, (int) $request->get_param('page'));
	$per_page = min(100, max(1, (int) $request->get_param('per_page')));
	$items = array_slice($items, ($page - 1) * $per_page, $per_page);
	return rest_ensure_response([
		'items'       => $items,
		'total'       => $total,
		'page'        => $page,
		'per_page'    => $per_page,
		'total_pages' => (int) ceil($total / $per_page),
	]);
}

function cam_crafts_atlas_format_item(WP_Post $post) {
	$get = function ($key) use ($post) { return get_post_meta($post->ID, CAM_CRAFTS_ATLAS_META_PREFIX . $key, true); };
	$activity_code = (string) $get('activity_code');
	$field_code = (string) $get('field_code');
	$sector_code = (string) $get('sector_code');
	if (preg_match('/^(\d{2})-(\d{2})-(\d{3})$/', $activity_code, $parts)) {
		$field_code = $parts[1];
		$sector_code = $parts[2];
	}
	$sector = cam_crafts_atlas_get_sector($field_code, $sector_code);
	return [
		'id'               => $post->ID,
		'activity_code'    => $activity_code,
		'activity_name'    => get_the_title($post),
		'activity_name_fr' => (string) $get('activity_name_fr'),
		'activity_name_en' => (string) $get('activity_name_en'),
		'field_code'       => $field_code,
		'sector_code'      => $sector_code,
		'branch_field'     => (string) ($get('branch_field') ?: ($sector['sector_name_ar'] ?? '')),
		'content_ar'       => html_entity_decode(wp_strip_all_tags(strip_shortcodes($post->post_content)), ENT_QUOTES, get_bloginfo('charset')),
		'content_ar_source' => (string) $get('content_ar_source'),
		'content_ar_review_status' => (string) $get('content_ar_review_status'),
		'content_fr'       => (string) $get('content_fr'),
		'content_en'       => (string) $get('content_en'),
		'english_translation_source' => (string) $get('english_translation_source'),
		'english_translation_review_status' => (string) $get('english_translation_review_status'),
		'legal_conditions' => (string) $get('legal_conditions'),
		'sort_order'       => (int) $get('sort_order'),
	];
}

function cam_crafts_atlas_contains($haystack, $needle) {
	if (function_exists('mb_stripos')) {
		return mb_stripos($haystack, $needle, 0, 'UTF-8') !== false;
	}
	return stripos($haystack, $needle) !== false;
}

add_action('wp_enqueue_scripts', 'cam_crafts_atlas_enqueue_frontend');
function cam_crafts_atlas_enqueue_frontend() {
	wp_enqueue_script('cam-crafts-atlas', plugin_dir_url(__FILE__) . 'assets/cam-atlas.js', [], CAM_CRAFTS_ATLAS_VERSION, true);
	wp_localize_script('cam-crafts-atlas', 'CAMCraftsAtlas', [
		'restUrl' => esc_url_raw(rest_url('cam/v1/activities')),
	]);
}
