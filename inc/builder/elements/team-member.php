<?php
/**
 * Zola Builder element: Team Member.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Team Member element. */
function zola_builder_register_team_member_element(): void {
	$align  = array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' );
	$level  = array( 'type' => 'select', 'label' => __( 'Title level', 'zola' ), 'default' => '3', 'choices' => zola_builder_choices( 'level' ) );
	$assets = zola_builder_extra_assets();

	$links = array();
	foreach ( zola_builder_team_networks() as $key => $label ) {
		/* translators: %s: a website, such as LinkedIn. */
		$links[ $key ] = array( 'type' => 'url', 'label' => sprintf( __( '%s link', 'zola' ), $label ), 'group' => 'links' );
	}
	zola_builder_register_element( 'zola_team', array(
		'title'   => __( 'Team Member', 'zola' ),
		'icon'    => 'id',
		'options' => array(
			'id'         => array( 'type' => 'image', 'label' => __( 'Photo', 'zola' ) ),
			'name'       => array( 'type' => 'text', 'label' => __( 'Name', 'zola' ) ),
			'role'       => array( 'type' => 'text', 'label' => __( 'Role', 'zola' ) ),
			'level'      => $level,
			'shape'      => array( 'type' => 'select', 'label' => __( 'Photo shape', 'zola' ), 'default' => 'circle', 'choices' => array( 'circle' => __( 'Circle', 'zola' ), 'rounded' => __( 'Rounded', 'zola' ), 'square' => __( 'Square', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'circle' => 'circle', 'rounded' => 'square-rounded', 'square' => 'square' ) ),
			'align'      => $align,
			'link_style' => array( 'type' => 'select', 'label' => __( 'Show links as', 'zola' ), 'default' => 'text', 'choices' => array( 'text' => __( 'Names', 'zola' ), 'icons' => __( 'Icons', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'text' => 'letter-t', 'icons' => 'icons' ), 'group' => 'links' ),
			'email'      => array( 'type' => 'email', 'label' => __( 'Email', 'zola' ), 'group' => 'links' ),
		) + $links,
		'content' => array( 'type' => 'rich', 'label' => __( 'About', 'zola' ), 'target' => 'zola-el-team__bio' ),
		'preset'  => array(
			'atts'    => array( 'name' => __( 'Full name', 'zola' ), 'role' => __( 'Role', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'One or two sentences about this person.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_team',
	) + $assets );
}
add_action( 'init', 'zola_builder_register_team_member_element', 9 );

/** The icon each link shows when links are shown as icons, link key => icon name. */
function zola_builder_team_icons(): array {
	return array(
		'email'     => 'mail',
		'website'   => 'world-www',
		'linkedin'  => 'brand-linkedin',
		'facebook'  => 'brand-facebook',
		'instagram' => 'brand-instagram',
		'x'         => 'brand-x',
		'youtube'   => 'brand-youtube',
		'line'      => 'brand-line',
	);
}

/** Sites a team member can link to, key => name. */
function zola_builder_team_networks(): array {
	return array(
		'website'   => __( 'Website', 'zola' ),
		'linkedin'  => 'LinkedIn',
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'x'         => 'X',
		'youtube'   => 'YouTube',
		'line'      => 'LINE',
	);
}

function zola_builder_render_team( array $atts, string $inner ): string {
	$html = zola_builder_picture( $atts['id'], 'medium', array( 'class' => 'zola-el-team__photo', 'alt' => '', 'sizes' => '(max-width: 600px) 50vw, 240px' ) );
	if ( '' !== $atts['name'] ) {
		$html .= sprintf( '<h%1$d class="zola-el-team__name">%2$s</h%1$d>', (int) $atts['level'], esc_html( $atts['name'] ) );
	}
	if ( '' !== $atts['role'] ) {
		$html .= '<p class="zola-el-team__role">' . esc_html( $atts['role'] ) . '</p>';
	}
	if ( '' !== trim( $inner ) ) {
		$html .= '<div class="zola-el-team__bio">' . zola_builder_rich( $inner ) . '</div>';
	}

	// As icons, a link is named by its label for screen readers and shows the site's mark.
	$icons = 'icons' === $atts['link_style'] ? zola_builder_team_icons() : array();
	$text  = static function ( string $key, string $label ) use ( $icons ): string {
		return isset( $icons[ $key ] )
			? ' aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . zola_icon( $icons[ $key ] )
			: '>' . esc_html( $label );
	};
	$links = array();
	if ( '' !== $atts['email'] ) {
		$email   = antispambot( $atts['email'] );
		$links[] = '<a href="mailto:' . esc_attr( $email ) . '"' . $text( 'email', __( 'Email', 'zola' ) ) . '</a>';
	}
	foreach ( zola_builder_team_networks() as $key => $label ) {
		$url = esc_url( $atts[ $key ] );
		if ( '' !== $url ) {
			$links[] = '<a href="' . $url . '" rel="noopener"' . $text( $key, $label ) . '</a>';
		}
	}
	if ( $links ) {
		$name  = '' === $atts['name'] ? __( 'Links', 'zola' ) : $atts['name'];
		$html .= '<ul class="zola-el-team__links' . ( $icons ? ' zola-el-team__links--icons' : '' ) . '" aria-label="' . esc_attr( $name ) . '"><li>' . implode( '</li><li>', $links ) . '</li></ul>';
	}
	if ( '' === $html ) {
		return '';
	}
	return sprintf( '<div class="zola-el-team zola-el-team--%s zola-el-team--%s">%s</div>', esc_attr( $atts['align'] ), esc_attr( $atts['shape'] ), $html );
}
