<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$s    = amro_settings();
$last = get_option( 'amro_last_backup' );
amro_page_head( 'Backup & Settings' );
?>
<div class="amro-row amro-align-start">
	<section class="amro-card amro-grow3">
		<?php amro_form_open( 'amro_save_settings' ); ?>
			<h2>Shop Details</h2>
			<div class="amro-logo-row">
				<div class="amro-logo-box" id="amro-logo-preview"><?php echo $s['logo'] ? '<img src="' . esc_url( $s['logo'] ) . '" alt="Shop logo">' : 'Shop logo'; ?></div>
				<input type="hidden" name="logo" id="amro-logo" value="<?php echo esc_attr( $s['logo'] ); ?>">
				<button type="button" class="amro-btn amro-btn-secondary" id="amro-logo-btn">Upload Logo</button>
				<button type="button" class="amro-btn-link amro-del" id="amro-logo-clear" <?php echo $s['logo'] ? '' : 'hidden'; ?>>Remove</button>
			</div>
			<div class="amro-grid2">
				<div><label for="s-name">Shop name</label><input id="s-name" name="shop_name" class="amro-input" value="<?php echo esc_attr( $s['shop_name'] ); ?>"></div>
				<div><label for="s-tag">Tagline</label><input id="s-tag" name="tagline" class="amro-input" value="<?php echo esc_attr( $s['tagline'] ); ?>"></div>
				<div><label for="s-phone">Phone</label><input id="s-phone" name="phone" class="amro-input" value="<?php echo esc_attr( $s['phone'] ); ?>"></div>
				<div><label for="s-cur">Currency label</label><input id="s-cur" name="currency" class="amro-input" value="<?php echo esc_attr( $s['currency'] ); ?>"></div>
				<div class="amro-span2"><label for="s-addr">Address</label><input id="s-addr" name="address" class="amro-input" value="<?php echo esc_attr( $s['address'] ); ?>"></div>
			</div>

			<h2>Invoice Settings</h2>
			<div class="amro-grid2">
				<div><label for="s-pre">Invoice prefix</label><input id="s-pre" name="invoice_prefix" class="amro-input" value="<?php echo esc_attr( $s['invoice_prefix'] ); ?>"></div>
				<div><label for="s-pap">Paper size</label><select id="s-pap" name="paper" class="amro-input"><?php echo amro_options( array( '80mm' => '80mm thermal printer', 'a4' => 'A4 printer' ), $s['paper'] ); // phpcs:ignore ?></select></div>
				<div class="amro-span2"><label for="s-foot">Invoice footer note</label><input id="s-foot" name="footer" class="amro-input" value="<?php echo esc_attr( $s['footer'] ); ?>"></div>
			</div>

			<h2>Lists &amp; Reminders</h2>
			<div class="amro-grid2">
				<div><label for="s-pc">Product categories (one per line)</label><textarea id="s-pc" name="product_categories" rows="5" class="amro-input"><?php echo esc_textarea( $s['product_categories'] ); ?></textarea></div>
				<div><label for="s-ec">Expense categories (one per line)</label><textarea id="s-ec" name="expense_categories" rows="5" class="amro-input"><?php echo esc_textarea( $s['expense_categories'] ); ?></textarea></div>
				<div><label for="s-rd">Show service reminders this many days ahead</label><input id="s-rd" type="number" min="1" max="60" name="reminder_days" class="amro-input" value="<?php echo esc_attr( $s['reminder_days'] ); ?>"></div>
			</div>
			<h2>Website</h2>
			<p class="amro-muted amro-small">Shown on the public website. Leave a price blank to show "Ask us".</p>
			<div class="amro-grid2">
				<div><label for="s-wa">WhatsApp number</label><input id="s-wa" name="whatsapp" class="amro-input" value="<?php echo esc_attr( $s['whatsapp'] ); ?>" placeholder="03XX XXXXXXX"></div>
				<div><label for="s-em">Email for website enquiries</label><input id="s-em" type="email" name="email" class="amro-input" value="<?php echo esc_attr( $s['email'] ); ?>"></div>
				<div><label for="s-hr">Opening hours</label><input id="s-hr" name="hours" class="amro-input" value="<?php echo esc_attr( $s['hours'] ); ?>" placeholder="Mon–Sat, 10am–8pm"></div>
				<div><label for="s-ar">Areas you serve</label><input id="s-ar" name="areas" class="amro-input" value="<?php echo esc_attr( $s['areas'] ); ?>" placeholder="e.g. Gulshan, Johar, PECHS"></div>
				<div><label for="s-wy">Warranty (years)</label><input id="s-wy" name="warranty_years" class="amro-input" value="<?php echo esc_attr( $s['warranty_years'] ); ?>"></div>
				<div><label for="s-ih">Home installation charge</label><input id="s-ih" name="install_home" class="amro-input" value="<?php echo esc_attr( $s['install_home'] ); ?>" placeholder="e.g. 2000"></div>
				<div><label for="s-ir">Re-installation charge</label><input id="s-ir" name="install_reinstall" class="amro-input" value="<?php echo esc_attr( $s['install_reinstall'] ); ?>"></div>
				<div><label for="s-ss">Single service visit</label><input id="s-ss" name="service_single" class="amro-input" value="<?php echo esc_attr( $s['service_single'] ); ?>"></div>
				<div><label for="s-sy">Yearly care plan (per year)</label><input id="s-sy" name="service_yearly" class="amro-input" value="<?php echo esc_attr( $s['service_yearly'] ); ?>"></div>
				<div><label for="s-map">Google Maps link</label><input id="s-map" name="map_url" class="amro-input" value="<?php echo esc_attr( $s['map_url'] ); ?>" placeholder="https://maps.google.com/..."></div>
				<div class="amro-span2"><label for="s-story">About us – shop story</label><textarea id="s-story" name="about_story" rows="4" class="amro-input" placeholder="When the shop started, who started it, and why. 3–4 sentences."><?php echo esc_textarea( $s['about_story'] ); ?></textarea></div>
			</div>
			<div class="amro-formbar"><button class="amro-btn amro-btn-primary" type="submit">Save Settings</button></div>
		</form>
	</section>

	<div class="amro-grow2 amro-stack">
		<section class="amro-card">
			<h2>Data Backup</h2>
			<p class="amro-muted">Last backup: <strong><?php echo $last ? esc_html( amro_date( $last, 'j M Y, g:i A' ) ) : 'never'; ?></strong></p>
			<p><?php echo amro_btn( 'Download Backup Now', amro_action_url( 'amro_backup_download' ), 'primary', 'style="width:100%;text-align:center"' ); // phpcs:ignore ?></p>
			<p class="amro-small amro-muted">Keep a copy on a USB drive or Google Drive every week. For full-site backups (including WordPress itself) also install a plugin like UpdraftPlus.</p>
			<details class="amro-more">
				<summary>Restore from a backup file</summary>
				<?php amro_form_open( 'amro_backup_restore', 'enctype="multipart/form-data"' ); ?>
					<input type="file" name="backup" accept=".json,application/json" required aria-label="Backup file">
					<label class="amro-check"><input type="checkbox" name="confirm" value="1"> I understand this replaces ALL current shop data</label>
					<button class="amro-btn amro-btn-danger" type="submit">Restore</button>
				</form>
			</details>
		</section>
		<section class="amro-card">
			<div class="amro-card-head"><h2>Users</h2><a class="amro-link" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>">+ Add user</a></div>
			<?php
			$roles = array(
				'administrator'   => 'Admin · full access',
				'amro_manager'    => 'Manager · full shop access',
				'amro_cashier'    => 'Cashier · POS, customers, installations (no profit, no settings)',
				'amro_technician' => 'Technician · installations only',
			);
			foreach ( $roles as $role => $label ) :
				$users = get_users( array( 'role' => $role, 'fields' => array( 'display_name' ) ) );
				?>
				<div class="amro-listrow amro-sep"><span><strong><?php echo esc_html( $users ? implode( ', ', wp_list_pluck( $users, 'display_name' ) ) : '—' ); ?></strong></span><?php echo amro_badge( $label, 'grey' ); // phpcs:ignore ?></div>
			<?php endforeach; ?>
			<p class="amro-small amro-muted">When adding a user, choose the role "RO Shop Cashier", "RO Shop Manager" or "RO Technician".</p>
		</section>
	</div>
</div>
