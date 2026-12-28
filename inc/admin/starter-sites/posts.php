<?php
/**
 * Starter sites: the posts they can bring: title, category, picture, and text as
 * its paragraphs. Read by zola_starter_sites() each time, so the words are in
 * the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'wood'     => array(
		'title'    => __( 'How to choose wood that lasts', 'zola' ),
		'category' => __( 'Advice', 'zola' ),
		'picture'  => 'workshop',
		'text'     => array(
			__( 'Hold the plank up and look along it. If it bends like a bow, put it back. Wood that is not straight in the shop will not become straight in your kitchen.', 'zola' ),
			__( 'Then look at the ends. Rings close together mean the tree grew slowly, and slow wood is hard wood. That is the one you want for a table.', 'zola' ),
			__( 'Oil it twice in the first year and once in every year after. It takes an hour, and your children will still have the table.', 'zola' ),
		),
	),
	'corner'   => array(
		'title'    => __( 'A corner café in twelve days', 'zola' ),
		'category' => __( 'Stories', 'zola' ),
		'picture'  => 'cafe',
		'text'     => array(
			__( 'The keys came on a Monday. The room had been a shoe shop, and there were still two left boots in the back.', 'zola' ),
			__( 'We kept the floor, moved the counter to the window and hung the lamps low, so that people can see each other in the evening.', 'zola' ),
			__( 'On the second Saturday the first coffee was served. The boots now stand by the door, with flowers in them.', 'zola' ),
		),
	),
	'plants'   => array(
		'title'    => __( 'Five plants that forgive you', 'zola' ),
		'category' => __( 'Advice', 'zola' ),
		'picture'  => 'plants',
		'text'     => array(
			__( 'Some plants need a gardener. These five only need a window and somebody who comes home now and then.', 'zola' ),
			__( 'Water them when the soil is dry as deep as your finger. Not before: more plants drown than go thirsty.', 'zola' ),
			__( 'Turn the pot a little every week, and they grow straight. That is all there is to it.', 'zola' ),
		),
	),
	'sea'      => array(
		'title'    => __( 'Three days by the sea', 'zola' ),
		'category' => __( 'Places', 'zola' ),
		'picture'  => 'sea',
		'text'     => array(
			__( 'On the first day you still check your phone. On the second you forget where it is. The third is the one you came for.', 'zola' ),
			__( 'Go in the week after a holiday. The rooms cost half, the beach is empty, and the cook has time to talk.', 'zola' ),
			__( 'Eat where the fishermen eat. There is no menu, and you will not miss it.', 'zola' ),
		),
	),
	'bread'    => array(
		'title'    => __( 'Bread for people in a hurry', 'zola' ),
		'category' => __( 'Food', 'zola' ),
		'picture'  => 'food',
		'text'     => array(
			__( 'Four things: flour, water, salt and time. The first three take five minutes, and the last one works while you sleep.', 'zola' ),
			__( 'Stir it in the evening, cover the bowl and go to bed. In the morning, fold it four times and let it rest while the oven gets hot.', 'zola' ),
			__( 'Half an hour later the whole street knows what you are having for breakfast.', 'zola' ),
		),
	),
	'desk'     => array(
		'title'    => __( 'A desk you want to sit at', 'zola' ),
		'category' => __( 'Work', 'zola' ),
		'picture'  => 'desk',
		'text'     => array(
			__( 'Clear it on Friday and Monday starts by itself. Only three things may stay: a lamp, a notebook and something green.', 'zola' ),
			__( 'Put the screen at arm’s length, with its top at the height of your eyes. Your neck will thank you by Wednesday.', 'zola' ),
			__( 'And turn it to the window. You will look up more often, which is where most good ideas are.', 'zola' ),
		),
	),
	'meetings' => array(
		'title'    => __( 'Fewer meetings, better days', 'zola' ),
		'category' => __( 'Work', 'zola' ),
		'picture'  => 'city',
		'text'     => array(
			__( 'We counted ours once. Eleven in a week, and nobody could say what four of them were for.', 'zola' ),
			__( 'Now each one needs a question that it has to answer. When the question is answered the meeting is over, even after six minutes.', 'zola' ),
			__( 'The rest we write down. Reading takes a minute, and you can do it when it suits you.', 'zola' ),
		),
	),
	'walk'     => array(
		'title'    => __( 'A walk before breakfast', 'zola' ),
		'category' => __( 'Places', 'zola' ),
		'picture'  => 'hills',
		'text'     => array(
			__( 'The path begins behind the bus stop, where nobody looks for one. Take it at six, when the mist is still in the valley.', 'zola' ),
			__( 'It is forty minutes up and thirty down. Halfway there is a bench that somebody built and never put a name on.', 'zola' ),
			__( 'Sit there until the sun reaches your shoes. Then go down and have two breakfasts.', 'zola' ),
		),
	),
);
