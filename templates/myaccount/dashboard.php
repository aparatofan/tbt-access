<?php
/**
 * My Account dashboard — TBT Access 0.7.0 override.
 *
 * The learner's and teacher's home. Renders only what
 * tbt_access_account_dashboard_data() returns (no queries here). Does not
 * fire woocommerce_account_dashboard (Phase 0.3: only TBT Access used it).
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

defined( 'ABSPATH' ) || exit;

$tbt_t    = 'tbt_access_account_text';
$tbt_data = tbt_access_account_dashboard_data( get_current_user_id() );
$tbt_pass = $tbt_data['pass'];
$tbt_crs  = $tbt_data['courses'];
$tbt_lvl  = $tbt_data['level'];
$tbt_res  = $tbt_data['results'];
$tbt_pts  = $tbt_data['points'];
$tbt_stu  = $tbt_data['students'];
?>
<div class="tbt-acct-dash">

	<div class="tbt-acct-hello">
		<p class="tbt-acct-hello__title"><?php echo esc_html( $tbt_data['greeting']['title'] ); ?></p>
		<p class="tbt-acct-muted"><?php echo esc_html( $tbt_data['greeting']['line'] ); ?></p>
	</div>

	<?php if ( $tbt_pass ) : ?>
		<div class="tbt-acct-notice tbt-acct-notice--<?php echo 'expired' === $tbt_pass['state'] ? 'error' : 'info'; ?>" role="status">
			<span><b><?php echo esc_html( $tbt_t( 'pass_label' ) ); ?><?php echo 'expired' === $tbt_pass['state'] ? '' : ':'; ?></b> <?php echo esc_html( $tbt_pass['value'] ); ?></span>
			<?php if ( '' !== $tbt_pass['link_label'] ) : ?>
				<a href="<?php echo esc_url( $tbt_pass['link_url'] ); ?>"><?php echo esc_html( $tbt_pass['link_label'] ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<section class="tbt-acct-section" aria-labelledby="tbt-acct-h-courses">
		<div class="tbt-acct-head">
			<h2 class="tbt-acct-h2" id="tbt-acct-h-courses"><?php echo esc_html( $tbt_t( 'courses_title' ) ); ?></h2>
			<?php if ( $tbt_crs['tiles'] ) : ?>
				<a class="tbt-acct-link" href="<?php echo esc_url( $tbt_crs['all_url'] ); ?>"><?php echo esc_html( $tbt_t( 'courses_all' ) ); ?></a>
			<?php endif; ?>
		</div>

		<?php if ( $tbt_crs['tiles'] ) : ?>
			<div class="tbt-acct-tiles">
				<?php foreach ( $tbt_crs['tiles'] as $tbt_tile ) : ?>
					<?php $tbt_tag = '' !== $tbt_tile['url'] ? 'a' : 'div'; ?>
					<<?php echo $tbt_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a or div. ?> class="tbt-acct-tile"<?php echo 'a' === $tbt_tag ? ' href="' . esc_url( $tbt_tile['url'] ) . '"' : ''; ?>>
						<span class="tbt-acct-tile__media<?php echo '' === $tbt_tile['image'] ? ' tbt-acct-tile__media--tree' : ''; ?>">
							<?php if ( '' !== $tbt_tile['image'] ) : ?>
								<?php echo wp_kses_post( $tbt_tile['image'] ); ?>
							<?php else : ?>
								<img class="tbt-acct-tile__tree" src="<?php echo esc_url( TBT_ACCESS_URL . 'assets/tbt-tree-white.svg' ); ?>" alt="" loading="lazy">
							<?php endif; ?>
						</span>
						<span class="tbt-acct-tile__body">
							<span class="tbt-acct-tile__name"><?php echo esc_html( $tbt_tile['name'] ); ?></span>
							<span class="tbt-acct-tile__meta"><?php echo esc_html( $tbt_tile['meta'] ); ?></span>
							<?php if ( 'a' === $tbt_tag ) : ?>
								<span class="tbt-acct-tile__go"><?php echo esc_html( $tbt_t( 'course_go' ) ); ?></span>
							<?php endif; ?>
						</span>
					</<?php echo $tbt_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a or div. ?>>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="tbt-acct-empty">
				<div>
					<p class="tbt-acct-h3"><?php echo esc_html( $tbt_t( 'courses_empty' ) ); ?></p>
					<p class="tbt-acct-muted"><?php echo esc_html( $tbt_t( 'courses_empty_line' ) ); ?></p>
				</div>
				<div class="tbt-acct-acts">
					<a class="tbt-shop-btn" href="<?php echo esc_url( $tbt_crs['browse_url'] ); ?>"><?php echo esc_html( $tbt_t( 'courses_browse' ) ); ?></a>
					<?php if ( '' !== $tbt_crs['try_url'] ) : ?>
						<a class="tbt-shop-btn tbt-shop-btn--ghost" href="<?php echo esc_url( $tbt_crs['try_url'] ); ?>"><?php echo esc_html( $tbt_t( 'courses_try' ) ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</section>

	<?php if ( $tbt_lvl ) : ?>
		<section class="tbt-acct-card tbt-acct-level" aria-labelledby="tbt-acct-h-level" data-tbt-animate>
			<div class="tbt-acct-head">
				<h2 class="tbt-acct-h2" id="tbt-acct-h-level"><?php echo esc_html( $tbt_t( 'level_title' ) ); ?></h2>
				<span class="tbt-acct-pill tbt-acct-pill--blue"><?php echo esc_html( $tbt_t( 'level_pill' ) ); ?></span>
			</div>

			<div class="tbt-acct-level__top">
				<div class="tbt-acct-badge"><b><?php echo esc_html( $tbt_lvl['level'] ); ?></b><span><?php echo esc_html( $tbt_t( 'level_badge' ) ); ?></span></div>
				<div class="tbt-acct-level__text">
					<p class="tbt-acct-level__name"><?php echo esc_html( $tbt_lvl['name'] ); ?></p>
					<?php if ( '' !== $tbt_lvl['desc'] ) : ?>
						<p class="tbt-acct-level__desc"><?php echo esc_html( $tbt_lvl['desc'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $tbt_lvl['near'] ) : ?>
						<p class="tbt-acct-level__near"><?php echo esc_html( $tbt_lvl['near'] ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="tbt-acct-bars">
				<?php foreach ( $tbt_lvl['bars'] as $tbt_bar ) : ?>
					<?php $tbt_none = '' === $tbt_bar['value']; ?>
					<div class="tbt-acct-bar<?php echo $tbt_none ? ' tbt-acct-bar--none' : ''; ?>">
						<span class="tbt-acct-bar__label" aria-hidden="true"><?php echo tbt_access_account_icon( $tbt_bar['key'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><?php echo esc_html( $tbt_bar['label'] ); ?></span>
						<span class="tbt-acct-bar__track" aria-hidden="true"><span class="tbt-acct-bar__fill" style="--w: <?php echo esc_attr( $tbt_bar['pct'] ); ?>%"></span></span>
						<span class="tbt-acct-bar__value" aria-hidden="true"><?php echo $tbt_none ? '—' : esc_html( $tbt_bar['value'] ); ?></span>
						<span class="screen-reader-text tbt-acct-sr"><?php echo esc_html( $tbt_bar['label'] . ': ' . ( $tbt_none ? $tbt_t( 'level_unset' ) : $tbt_bar['value'] ) ); ?></span>
					</div>
				<?php endforeach; ?>
				<div class="tbt-acct-scale" aria-hidden="true">
					<span></span>
					<span class="tbt-acct-scale__ticks">
						<?php foreach ( $tbt_lvl['ticks'] as $tbt_tick => $tbt_pos ) : ?>
							<span style="left: <?php echo esc_attr( $tbt_pos ); ?>%"><?php echo esc_html( $tbt_tick ); ?></span>
						<?php endforeach; ?>
					</span>
					<span></span>
				</div>
			</div>

			<?php if ( '' !== $tbt_lvl['foot'] ) : ?>
				<p class="tbt-acct-level__foot"><?php echo esc_html( $tbt_lvl['foot'] ); ?></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( $tbt_res || $tbt_pts ) : ?>
		<div class="tbt-acct-duo<?php echo $tbt_res && $tbt_pts ? '' : ' tbt-acct-duo--single'; ?>">
			<?php if ( $tbt_res ) : ?>
				<section class="tbt-acct-card" aria-labelledby="tbt-acct-h-results">
					<div class="tbt-acct-head">
						<h2 class="tbt-acct-h2" id="tbt-acct-h-results"><?php echo esc_html( $tbt_t( 'results_title' ) ); ?></h2>
						<?php if ( '' !== $tbt_res['all_url'] ) : ?>
							<a class="tbt-acct-link" href="<?php echo esc_url( $tbt_res['all_url'] ); ?>"><?php echo esc_html( $tbt_t( 'results_all' ) ); ?></a>
						<?php endif; ?>
					</div>
					<ul class="tbt-acct-results">
						<?php foreach ( $tbt_res['rows'] as $tbt_row ) : ?>
							<li>
								<span class="tbt-acct-results__title"><?php echo esc_html( $tbt_row['title'] ); ?></span>
								<?php if ( '' !== $tbt_row['score'] ) : ?>
									<span class="tbt-acct-results__score"><?php echo esc_html( $tbt_row['score'] ); ?></span>
								<?php else : ?>
									<span class="tbt-acct-results__score tbt-acct-results__score--done"><?php echo esc_html( $tbt_t( 'results_done' ) ); ?></span>
								<?php endif; ?>
								<span class="tbt-acct-results__meta"><span class="tbt-acct-pill"><?php echo esc_html( $tbt_row['tool'] ); ?></span><?php echo esc_html( $tbt_row['when'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( $tbt_pts ) : ?>
				<section class="tbt-acct-card tbt-acct-points" aria-labelledby="tbt-acct-h-points" data-tbt-animate>
					<h2 class="tbt-acct-h2" id="tbt-acct-h-points"><?php echo esc_html( $tbt_t( 'points_title' ) ); ?></h2>
					<p class="tbt-acct-points__num"><b data-tbt-count="<?php echo esc_attr( $tbt_pts['balance'] ); ?>"><?php echo esc_html( $tbt_pts['balance'] ); ?></b><span><?php echo esc_html( $tbt_pts['unit'] ); ?></span></p>
					<p class="tbt-acct-muted tbt-acct-small"><?php echo esc_html( $tbt_t( 'points_line' ) ); ?></p>
					<?php if ( $tbt_pts['week'] > 0 ) : ?>
						<p class="tbt-acct-points__week"><b>+<?php echo esc_html( $tbt_pts['week'] ); ?></b> <?php echo esc_html( $tbt_t( 'points_week' ) ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $tbt_pts['url'] ) : ?>
						<div class="tbt-acct-acts tbt-acct-points__acts"><a class="tbt-shop-btn" href="<?php echo esc_url( $tbt_pts['url'] ); ?>"><?php echo esc_html( $tbt_t( 'points_button' ) ); ?></a></div>
					<?php endif; ?>
				</section>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $tbt_stu ) : ?>
		<section class="tbt-acct-card" aria-labelledby="tbt-acct-h-students">
			<div class="tbt-acct-head">
				<h2 class="tbt-acct-h2" id="tbt-acct-h-students"><?php echo esc_html( $tbt_t( 'students_title' ) ); ?> <span class="tbt-acct-count">· <?php echo esc_html( $tbt_stu['count'] ); ?></span></h2>
				<?php if ( '' !== $tbt_stu['all_url'] ) : ?>
					<a class="tbt-acct-link" href="<?php echo esc_url( $tbt_stu['all_url'] ); ?>"><?php echo esc_html( $tbt_t( 'students_all' ) ); ?></a>
				<?php endif; ?>
			</div>
			<ul class="tbt-acct-students">
				<?php foreach ( $tbt_stu['list'] as $tbt_s ) : ?>
					<?php $tbt_link = '' !== $tbt_stu['all_url']; ?>
					<li class="tbt-acct-student tbt-acct-student--c<?php echo (int) $tbt_s['colour']; ?><?php echo $tbt_link ? ' tbt-acct-student--link' : ''; ?>">
						<?php if ( $tbt_link ) : ?>
							<a class="tbt-acct-student__link" href="<?php echo esc_url( $tbt_stu['all_url'] ); ?>" aria-label="<?php echo esc_attr( sprintf( $tbt_t( 'students_open' ), $tbt_s['name'] ) ); ?>">
						<?php endif; ?>
						<span class="tbt-acct-student__name"><?php echo esc_html( $tbt_s['name'] ); ?></span>
						<span class="tbt-acct-pill tbt-acct-pill--mono"><?php echo esc_html( $tbt_s['level'] ); ?></span>
						<?php if ( $tbt_link ) : ?>
							</a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="tbt-acct-muted tbt-acct-small tbt-acct-students__line"><?php echo esc_html( $tbt_t( 'students_line' ) ); ?></p>
		</section>
	<?php endif; ?>

</div>
