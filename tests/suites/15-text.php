<?php
/**
 * Labels and names come back as plain text, content keeps its HTML.
 *
 * @package CinqWpMcp
 */

declare( strict_types = 1 );

use CinqWpMcp\Acf\SchemaBuilder;
use CinqWpMcp\Support\Text;

section( 'Plain text' );

check( 'named entities are decoded', 'Grille d’étiquettes' === Text::plain( 'Grille d&rsquo;étiquettes' ) );
check( 'escaped ampersands are decoded', 'Guides & outils' === Text::plain( 'Guides &amp; outils' ) );
check( 'a non-breaking space stays one', "Explorer\u{00A0}:" === Text::plain( 'Explorer&nbsp;:' ) );
check( 'plain text is left alone', 'Déjà propre' === Text::plain( 'Déjà propre' ) );

section( 'Schemas' );

$schema = json_decode(
	(string) json_encode(
		SchemaBuilder::from_fields(
			array(
				array(
					'name'         => 'color',
					'label'        => 'Couleur d&rsquo;accent',
					'instructions' => 'Couleur de la <em>puce</em> d&rsquo;étiquette.',
					'type'         => 'select',
					'choices'      => array( 'bg-teal' => 'Sarcelle &amp; vert' ),
				),
				array(
					'name'  => 'text',
					'label' => 'Texte',
					'type'  => 'wysiwyg',
				),
			)
		)
	),
	true
);

$description = (string) ( $schema['properties']['color']['description'] ?? '' );

check( 'a field label is decoded', str_contains( $description, 'Couleur d’accent.' ), $description );
check( 'instructions are stripped and decoded', str_contains( $description, 'Couleur de la puce d’étiquette.' ), $description );
check( 'a choice label is decoded', str_contains( $description, 'bg-teal = Sarcelle & vert' ), $description );
check( 'rich text says spans are kept', str_contains( (string) ( $schema['properties']['text']['description'] ?? '' ), 'span' ) );
