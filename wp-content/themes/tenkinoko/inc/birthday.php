<?php
/** Private, per-site birthday preference. No year or age is collected. */
defined( 'ABSPATH' ) || exit;

function tenkinoko_birthday_key() {
	return '_tenkinoko_birthday_' . get_current_blog_id();
}

function tenkinoko_birthday_preference() {
	if ( ! is_user_logged_in() ) {
		return null;
	}
	$pref = get_user_meta( get_current_user_id(), tenkinoko_birthday_key(), true );
	if ( ! is_array( $pref ) || ! in_array( $pref['calendar'] ?? '', array( 'solar', 'lunar' ), true )
		|| ! tenkinoko_valid_monthday( $pref['date'] ?? '', 'lunar' === $pref['calendar'] ) ) {
		return null;
	}
	return $pref;
}

add_action( 'show_user_profile', static function ( $user ) {
	if ( get_current_user_id() !== $user->ID || ! current_user_can( 'edit_user', $user->ID ) ) {
		return;
	}
	$pref = tenkinoko_birthday_preference();
	?>
	<h2 id="tk-birthday"><?php esc_html_e( '个人生日', 'tenkinoko' ); ?></h2>
	<?php wp_nonce_field( 'tk_birthday_' . $user->ID, 'tk_birthday_nonce', false ); ?>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="tk-birthday-date"><?php esc_html_e( '生日（月-日）', 'tenkinoko' ); ?></label></th>
			<td>
				<select name="tk_birthday_calendar" aria-label="<?php esc_attr_e( '生日历法', 'tenkinoko' ); ?>">
					<option value="solar"><?php esc_html_e( '公历', 'tenkinoko' ); ?></option>
					<option value="lunar" <?php selected( $pref['calendar'] ?? '', 'lunar' ); ?>><?php esc_html_e( '农历', 'tenkinoko' ); ?></option>
				</select>
				<input type="text" id="tk-birthday-date" name="tk_birthday_date" value="<?php echo esc_attr( $pref['date'] ?? '' ); ?>" maxlength="5" placeholder="MM-DD" size="8" autocomplete="off">
				<p class="description"><?php esc_html_e( '例如 08-16。只保存月日和历法，日期不公开。清空并关闭效果后保存可删除。', 'tenkinoko' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( '生日效果', 'tenkinoko' ); ?></th>
			<td><label><input type="checkbox" name="tk_birthday_enabled" value="1" <?php checked( ! empty( $pref['enabled'] ) ); ?>>
				<?php esc_html_e( '生日当天为我显示生日主题', 'tenkinoko' ); ?></label>
				<p class="description"><?php esc_html_e( '仅登录本人可见，按北京时间判断。优先于全站节日，缺少对应日期的年份跳过，闰月不重复。', 'tenkinoko' ); ?></p>
				<?php if ( ! tenkinoko_setting( 'holidays_enabled' ) ) : ?>
					<p class="description"><?php esc_html_e( '站点已暂停节日主题，恢复后设置生效。', 'tenkinoko' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
	</table>
	<?php
} );

add_action( 'user_profile_update_errors', static function ( $errors, $update, $user ) {
	if ( ! $update || ! isset( $_POST['tk_birthday_nonce'] ) ) {
		return;
	}
	$id = get_current_user_id();
	if ( ! $id || $id !== (int) $user->ID || ! current_user_can( 'edit_user', $id )
		|| ! is_string( $_POST['tk_birthday_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tk_birthday_nonce'] ) ), 'tk_birthday_' . $id ) ) {
		$errors->add( 'tk_birthday_permission', __( '请刷新个人资料后再试。', 'tenkinoko' ) );
		return;
	}
	$calendar = $_POST['tk_birthday_calendar'] ?? '';
	$date     = $_POST['tk_birthday_date'] ?? null;
	$enabled  = isset( $_POST['tk_birthday_enabled'] );
	if ( ! in_array( $calendar, array( 'solar', 'lunar' ), true ) || ( $enabled && '1' !== $_POST['tk_birthday_enabled'] )
		|| ( ( '' !== $date || $enabled ) && ! tenkinoko_valid_monthday( $date, 'lunar' === $calendar ) ) ) {
		$errors->add( 'tk_birthday_date', __( '请填写有效的生日月日，例如 08-16。', 'tenkinoko' ) );
		return;
	}
	// Commit only if the full WordPress profile form succeeds.
	add_action( 'profile_update', static function ( $saved_id ) use ( $id, $calendar, $date, $enabled ) {
		if ( $saved_id !== $id ) {
			return;
		}
		if ( '' === $date ) {
			delete_user_meta( $id, tenkinoko_birthday_key() );
		} else {
			update_user_meta( $id, tenkinoko_birthday_key(), compact( 'calendar', 'date', 'enabled' ) );
		}
	} );
}, 10, 3 );

// Only the result for the current Beijing day goes to the authenticated page.
function tenkinoko_birthday_status( $timestamp = null ) {
	$pref = tenkinoko_birthday_preference();
	if ( empty( $pref['enabled'] ) || ! tenkinoko_setting( 'holidays_enabled' ) ) {
		return null;
	}
	$timestamp ??= time();
	$rule = array( 'preview' => false, 'lunar' => 'lunar' === $pref['calendar'], 'start' => $pref['date'], 'end' => $pref['date'] );
	return array(
		'day'    => (int) floor( ( $timestamp + 8 * HOUR_IN_SECONDS ) / DAY_IN_SECONDS ),
		'active' => tenkinoko_holiday_today( $rule, $timestamp ),
	);
}

add_action( 'template_redirect', static function () {
	if ( is_user_logged_in() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'Vary: Cookie', false );
	}
}, 0 );

// Read only. No user ID, calendar or target date accepted from the browser.
add_action( 'wp_ajax_tenkinoko_birthday_today', static function () {
	nocache_headers();
	wp_send_json_success( tenkinoko_birthday_status() );
} );
