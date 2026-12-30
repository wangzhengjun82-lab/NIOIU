<?php
/**
 * Gregorian/lunar dates, Hong Kong Observatory, https://www.hko.gov.hk/en/gts/time/conversion.htm
 * Generated with tools/tenkinoko-holidays/build-lunar.cjs. Local civil dates only.
 * Five base36 digits per year: New Year offset from Jan 1, leap month (0 = none),
 * and 13 month lengths in chronological order (least significant bit first).
 *
 * @package Tenkinoko
 */
defined( 'ABSPATH' ) || exit;

const TENKINOKO_LUNAR_YEARS =
	'3tp3m2yu1x27nt63l9hn2nkpn1w8ra3ctwq2hyl51nh3m34evm' .
	'2ao853qwpx2t6x71z82z3fmi52kqjv1q7vt3799l2ghaq3wjo2' .
	'2ytr924vgt3laae2qcae1tfp13cu6s2hz8p1qbo234gb62algm' .
	'3o2ej2t6xj1z7p23fo7u2njys1t809378092dms33tpqr2ys6j' .
	'225i33ih7x2qctm1w9xx3cv502hykp1nhqr34fit2808d3o2eu' .
	'2t6zx221ey3fn3m2ks6d1tave3a2bu2dqqd3qwlz2ys7q24yph' .
	'3ih912qd3m1w7fp3cvqd2hxl61ks5z31me32atei3o2ga2t755' .
	'221qq3ihci2krol1qmob378ln2dsq33qv1p2vz3h24yuh3lay1' .
	'2qefm1waat3cvfp2jsr13wity31kty27qut3o2qd2t7s92236a' .
	'3ihzm2nl7q1qdzq34fh32dsra3tobe2vzdh24urt3l9op2qd1v' .
	'1tfl73a0q32f5971ngpm31ld6281g53qwtg2w0951z98z3fo2d' .
	'2kqi51qkdp34fjp2dz8q3tosy2ytut252dm3lave2qe8l1w8q6' .
	'3a0ra2f5bp1ngs234es227smd3o2sl2t64r1z6hj3cvcb2kqje' .
	'1qe3a378tl2ec7m3tpw22ytd1251sb3ih572njjf1tisb3a0tp' .
	'2f5gq1nhw234g422auxx3o3z92t6xh1z8313fmwm2hxh11qene' .
	'379hl2gnte3tqj62ytra24ymu3ih5j2njo61tcr93a15h2hxs9' .
	'1ksk331llf2808b3o2ej2qdsr1z87u3fn1m2krqd1qmve378sq' .
	'2dtw53tpqt2vz1p225kd3ih852qcve1tdph3a2ed2hyyy1nogl' .
	'31ms62811q3o2fq2t7051z8aa3fnbm2ksdh1te8a34eq32axzr' .
	'3qvfv2vz2z225li3ihd62qd761w9453a1xh2f5aj1knff31l7v';

/** Input is a UTC timestamp already shifted to Beijing civil time. */
function tenkinoko_lunar_date( $local ) {
	$year = (int) gmdate( 'Y', $local );
	if ( $year < 1901 || $year > 2100 ) {
		return null;
	}
	for ( $i = 0; $i < 2 && $year >= 1901; ++$i, --$year ) {
		$code = intval( substr( TENKINOKO_LUNAR_YEARS, ( $year - 1901 ) * 5, 5 ), 36 );
		$days = (int) floor( ( $local - gmmktime( 0, 0, 0, 1, 1, $year ) ) / DAY_IN_SECONDS ) - ( $code >> 17 );
		if ( $days < 0 ) {
			continue; // January or early February can belong to the previous lunar year.
		}
		$leap = ( $code >> 13 ) & 15;
		for ( $k = 0; $k < ( $leap ? 13 : 12 ); ++$k ) {
			$length = 29 + ( ( $code >> $k ) & 1 );
			if ( $days < $length ) {
				$month = $leap && $k >= $leap ? $k : $k + 1;
				return array(
					'year' => $year,
					'date' => sprintf( '%02d-%02d', $month, $days + 1 ),
					'leap' => $leap && $leap === $k,
				);
			}
			$days -= $length;
		}
	}
	return null;
}
