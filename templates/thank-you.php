<?php
/**
 * Thank You page template (enhanced).
 *
 * - Shows Billing & Shipping addresses (if shipping is same/empty, shows note and repeats billing).
 * - Displays District (জেলা) and Sub-district/Upazila (উপজেলা) from common custom meta keys.
 *
 * Available variables from shortcode:
 * - $order (WC_Order|null)
 * - $custom_text (string)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Safely output an address block, or a placeholder if empty.
 *
 * @param string $html
 */
function wcty_render_address_block( $html ) {
	echo '<div class="wcty-address"> <strong>ঠিকানা:</strong>';
	echo '<p>';
	if ( $html ) {
		// Woo formats addresses with <br/> tags; allow permissible tags.
		echo wp_kses( $html, array( 'br' => array(), 'strong' => array(), 'em' => array(), 'span' => array() ) );
	} else {
		echo esc_html__( 'ঠিকানা নেই', 'woodmart-custom-thank-you' );
		}
	echo '</p>';
	echo '</div>';
}

/**
 * Return first non-empty order meta value from a list of candidate keys.
 *
 * @param WC_Order $order
 * @param array    $candidates
 * @return string
 */
function wcty_get_order_meta_value( $order, $candidates ) {
	if ( ! ( $order instanceof WC_Order ) ) {
		return '';
	}
	foreach ( $candidates as $key ) {
		$val = $order->get_meta( $key );
		if ( ! $val ) {
			// Try with leading underscore (Woo uses underscores for core billing_ meta).
			$val = $order->get_meta( '_' . ltrim( $key, '_' ) );
		}
		if ( is_string( $val ) ) {
			$val = trim( $val );
		}
		if ( ! empty( $val ) ) {
			return $val;
		}
	}
	return '';
}

/**
 * Helper: Normalized string for comparing formatted addresses.
 */
function wcty_normalize_text( $text ) {
	return trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $text ) ) );
}

?>
<div class="wcty-wrapper container wd-container">
	<div class="wcty-card wd-styles wd-shadow">
		<header class="wcty-header">
			<h1 class="wcty-title">আপনার অর্ডার সফল হয়েছে!</h1>
			<p class="wcty-subtitle"><?php echo esc_html( $custom_text ); ?></p>
		</header>

		<?php if ( $order instanceof WC_Order ) : ?>
			<section class="wcty-summary">
				<h2 class="wcty-section-title">অর্ডার সারাংশ</h2>
				<ul class="wcty-summary-list">
					<li><strong>অর্ডার নম্বর:</strong> <?php echo esc_html( $order->get_order_number() ); ?></li>
					<li><strong>তারিখ:</strong> <?php echo esc_html( $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) : '-' ); ?></li>
					<li><strong>মোট:</strong> <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></li>
					<li><strong>পেমেন্ট পদ্ধতি:</strong> <?php echo esc_html( $order->get_payment_method_title() ); ?></li>
				</ul>
			</section>

			<section class="wcty-products">
				<h2 class="wcty-section-title">পণ্যের তালিকা</h2>
				<div class="wcty-table-wrap">
					<table class="wcty-table">
						<thead>
							<tr>
								<th>পণ্যের নাম</th>
								<th>পরিমাণ</th>
								<th>মূল্য</th>
								<th>সাবটোটাল</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $order->get_items() as $item_id => $item ) : ?>
								<?php
								$qty      = $item->get_quantity();
								$subtotal = $item->get_total(); // excludes tax by default
								$unit     = $qty > 0 ? ( $subtotal / $qty ) : 0;
								?>
								<tr>
									<td class="wcty-product-name"><?php echo esc_html( $item->get_name() ); ?></td>
									<td><?php echo esc_html( $qty ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $unit, array( 'currency' => $order->get_currency() ) ) ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $subtotal, array( 'currency' => $order->get_currency() ) ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
						<tfoot>
							<tr>
								<th colspan="3" class="wcty-right">সাবটোটাল</th>
								<td><?php echo wp_kses_post( wc_price( $order->get_subtotal(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
							</tr>
							<?php if ( $order->get_shipping_total() > 0 ) : ?>
								<tr>
									<th colspan="3" class="wcty-right">ডেলিভারি চার্জ</th>
									<td><?php echo wp_kses_post( wc_price( $order->get_shipping_total(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
								</tr>
							<?php endif; ?>
							<?php if ( $order->get_discount_total() > 0 ) : ?>
								<tr>
									<th colspan="3" class="wcty-right">ডিসকাউন্ট</th>
									<td>-<?php echo wp_kses_post( wc_price( $order->get_discount_total(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
								</tr>
							<?php endif; ?>
							<?php if ( $order->get_total_tax() > 0 ) : ?>
								<tr>
									<th colspan="3" class="wcty-right">কর</th>
									<td><?php echo wp_kses_post( wc_price( $order->get_total_tax(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
								</tr>
							<?php endif; ?>
							<tr class="wcty-grand-total">
								<th colspan="3" class="wcty-right">সর্বমোট</th>
								<td><?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
							</tr>
						</tfoot>
					</table>
				</div>
			</section>

			<?php
			// -------- Address meta (District & Sub-district) ----------
			$billing_district     = wcty_get_order_meta_value( $order, array( 'billing_bd_district', 'billing_district_name', 'billing_city', 'billing_state' ) );
			$billing_subdistrict  = wcty_get_order_meta_value( $order, array( 'billing_bd_subdistrict', 'billing_upazila', 'billing_thana', 'billing_area' ) );

			$shipping_district    = wcty_get_order_meta_value( $order, array( 'shipping_bd_district', 'shipping_district_name', 'shipping_city', 'shipping_state' ) );
			$shipping_subdistrict = wcty_get_order_meta_value( $order, array( 'shipping_bd_subdistrict', 'shipping_upazila', 'shipping_thana', 'shipping_area' ) );

			$billing_formatted  = $order->get_formatted_billing_address();
			$shipping_formatted = $order->get_formatted_shipping_address();

			// If shipping address is empty or exactly same as billing, treat as "same as billing".
			$shipping_same = false;
			if ( empty( $shipping_formatted ) ) {
				$shipping_same = true;
			} else {
				$shipping_same = wcty_normalize_text( $billing_formatted ) === wcty_normalize_text( $shipping_formatted );
			}
			?>

			<section class="wcty-addresses">
				<h2 class="wcty-section-title">বিলিং ও শিপিং তথ্য</h2>
				<div class="wcty-grid">
					<div class="wcty-col">
						<?php if ( $order->get_formatted_billing_full_name() ) : ?>
							<p><strong>নাম:</strong> <?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></p>
						<?php endif; ?>
						<?php
						// Remove the name from the formatted billing address before rendering.
						$billing_address_only = $billing_formatted;

						// Try to remove the first line (usually the name) from the formatted address.
						if ( $billing_address_only ) {
							$lines = preg_split( '/<br\s*\/?>/i', $billing_address_only );
							if ( count( $lines ) > 1 ) {
								array_shift( $lines ); // Remove the first line (name)
								$billing_address_only = implode( '<br>', $lines );
							}
						}
						?>
						</strong> <?php wcty_render_address_block( $billing_address_only ); ?>

						<?php if ( $billing_district || $billing_subdistrict ) : ?>
							<p><strong>জেলা:</strong> <?php echo esc_html( $billing_district ?: '-' ); ?></p>
							<p><strong>উপজেলা:</strong> <?php echo esc_html( $billing_subdistrict ?: '-' ); ?></p>
						<?php endif; ?>
						<?php if ( $order->get_billing_phone() ) : ?>
							<p><strong>ফোন:</strong> <?php echo esc_html( $order->get_billing_phone() ); ?></p>
						<?php endif; ?>
						<?php if ( $order->get_billing_email() ) : ?>
							<p><strong>ইমেইল:</strong> <?php echo esc_html( $order->get_billing_email() ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			</section>
		<?php else : ?>
			<section class="wcty-summary">
				<h2 class="wcty-section-title">ধন্যবাদ!</h2>
				<p>আপনার অর্ডার গ্রহণ করা হয়েছে। আপনার ব্রাউজারে সঠিক লিংক না থাকায় আমরা বিস্তারিত দেখাতে পারিনি। অনুগ্রহ করে আপনার ইমেইল চেক করুন বা প্রয়োজনে আমাদের সাথে যোগাযোগ করুন।</p>
				<p><a class="wcty-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">শপে ফিরে যান</a></p>
			</section>
		<?php endif; ?>
	</div>
</div>
