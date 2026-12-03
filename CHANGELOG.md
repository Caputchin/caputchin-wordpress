# Changelog

## [0.2.3](https://github.com/Caputchin/caputchin-wordpress/compare/caputchin-wordpress-v0.2.2...caputchin-wordpress-v0.2.3) (2026-12-03)


### Bug Fixes

* give Contact Form 7 a fresh token after each checked submit ([f1827e7](https://github.com/Caputchin/caputchin-wordpress/commit/f1827e79d372af4bb3af26cc27fe825d5c790f6b))
* keep Contact Form 7 submits verified after 10 minutes and on resubmit ([7d871a9](https://github.com/Caputchin/caputchin-wordpress/commit/7d871a985ccdf708782d31189987b984beb01cdb))
* ship widget 3.8.0, which renews the token before it expires ([f196532](https://github.com/Caputchin/caputchin-wordpress/commit/f196532dafdf909d4950178dc0650fa834c8445e))

## [0.2.2](https://github.com/Caputchin/caputchin-wordpress/compare/caputchin-wordpress-v0.2.1...caputchin-wordpress-v0.2.2) (2026-12-02)


### Bug Fixes

* read the Fluent Forms token from its parsed form data, not top-level $_POST ([626c1e1](https://github.com/Caputchin/caputchin-wordpress/commit/626c1e1f44ec599f950320d5c64bd7c08aa2af0e))
* read the Fluent Forms token from its parsed form data, not top-level $_POST ([7a27950](https://github.com/Caputchin/caputchin-wordpress/commit/7a27950c9e60c279af55e27d839b68b902e74ce2))
* turn off the bundled Cap credit's referral data on the public site ([470d741](https://github.com/Caputchin/caputchin-wordpress/commit/470d741e903b57f808f41bd08666b2db35f349fe))
* turn off the bundled Cap credit's referral data on the public site ([8640db5](https://github.com/Caputchin/caputchin-wordpress/commit/8640db5afd1dfc7444786d886c489c62f826867e))

## [0.2.1](https://github.com/Caputchin/caputchin-wordpress/compare/caputchin-wordpress-v0.2.0...caputchin-wordpress-v0.2.1) (2026-12-01)


### Bug Fixes

* give the plugin its own Plugin URI ([3a0474f](https://github.com/Caputchin/caputchin-wordpress/commit/3a0474f7cefd36024d4d44829e27364a0101f216))
* give the plugin its own Plugin URI ([694284c](https://github.com/Caputchin/caputchin-wordpress/commit/694284c709a33b02808341524e5e89f4ab4a6c22))

## [0.2.0](https://github.com/Caputchin/caputchin-wordpress/compare/caputchin-wordpress-v0.1.1...caputchin-wordpress-v0.2.0) (2026-11-02)


### Features

* tag the dashboard and marketplace links for sign-up attribution ([c4b5a46](https://github.com/Caputchin/caputchin-wordpress/commit/c4b5a464b5ec2f7f673d9cbaeaaaa0e922d63fb3))
* tag the dashboard and marketplace links for sign-up attribution ([5aa34c1](https://github.com/Caputchin/caputchin-wordpress/commit/5aa34c11a429f4594e6430cda62b1fc31927618a))

## [0.1.1](https://github.com/Caputchin/caputchin-wordpress/compare/caputchin-wordpress-v0.1.0...caputchin-wordpress-v0.1.1) (2026-11-01)


### Bug Fixes

* **ci:** sync the readme Stable tag in the release zip and pass the version to the wordpress.org deploy ([d3794e9](https://github.com/Caputchin/caputchin-wordpress/commit/d3794e993e19d87b12745ecec71e84f14d615e4a))
* **ci:** sync the readme Stable tag in the release zip and pass the version to the wordpress.org deploy ([fa76e32](https://github.com/Caputchin/caputchin-wordpress/commit/fa76e32037ef259d6dcaf9648eb7f88f442fda94))
* ship the widget bundle in the plugin and document external services for wordpress.org ([2ea99e2](https://github.com/Caputchin/caputchin-wordpress/commit/2ea99e2c59757fc8c0027e044665c9067fa3f081))
* ship the widget bundle in the plugin instead of loading it from jsDelivr ([d951570](https://github.com/Caputchin/caputchin-wordpress/commit/d95157039054823bfa028d7fafd3c18a55a390e3))

## 0.1.0 (2026-06-10)


### Features

* add a settings Guide tab and dashboard/docs links; clarify the game default help ([a414fea](https://github.com/Caputchin/caputchin-wordpress/commit/a414fea1cbba80beb597196d1dde6c4dc1ae24b5))
* add caputchin-game widget support (shortcode + block) ([a0c9952](https://github.com/Caputchin/caputchin-wordpress/commit/a0c9952413f4146c762e84e76d9f78a86dceabec))
* add WPForms and Fluent Forms adapters; register adapters on plugins_loaded ([ab1a383](https://github.com/Caputchin/caputchin-wordpress/commit/ab1a3837d6d7baeeb833e8b1f612d89376c73812))
* configurable widget trigger + a Settings link on the plugins row ([a7b5257](https://github.com/Caputchin/caputchin-wordpress/commit/a7b525762ed7d85495b43c2e63c09b90d87490a8))
* initial Caputchin WordPress plugin with core verification and form adapters ([590c516](https://github.com/Caputchin/caputchin-wordpress/commit/590c5160763ea638c8c26c4fa5a60491c182da2f))
* tabbed settings page, game defaults, and game block sidebar controls ([ea83e5d](https://github.com/Caputchin/caputchin-wordpress/commit/ea83e5d7fd51edc1265fc07868c13ac7c05f6987))


### Bug Fixes

* drop bundled text-domain loading and the Domain Path header for WordPress.org ([4f83acb](https://github.com/Caputchin/caputchin-wordpress/commit/4f83acbfb3902aeadc7d4d8ef20a454774f03463))
* **e2e:** drop the literal [caputchin] in the post copy that rendered a duplicate widget ([b0e15fe](https://github.com/Caputchin/caputchin-wordpress/commit/b0e15fe413e34b712f3371b60f0c94cf25b5d2af))
* **e2e:** show the shortcode as escaped code in the test post, one live widget ([b9346a7](https://github.com/Caputchin/caputchin-wordpress/commit/b9346a789ec7cbfe4f3eb59f1952289872a2c0de))
* render the widget as a centered block with spacing in themes and forms ([c053295](https://github.com/Caputchin/caputchin-wordpress/commit/c053295d7e6507764b1f2d7d08e4bbeb6d5d3af7))
* validate the widget trigger override at the markup layer ([e46d0cc](https://github.com/Caputchin/caputchin-wordpress/commit/e46d0ccb36171b362fd6e6e483dd5e0aa77dd1f7))
