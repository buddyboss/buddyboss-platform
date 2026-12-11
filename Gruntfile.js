/* jshint node:true */
/* global module */
module.exports = function (grunt) {
	// Build a GitHub clone URL for the buddyboss org, choosing between SSH
	// (`git@github.com:...`) and HTTPS (`https://github.com/...`) at runtime.
	//
	// Order of precedence:
	//   1. `GIT_PROTOCOL` env var, if set to "ssh" or "https" (explicit override).
	//   2. Default: SSH — `buddyboss-platform-api` is a private repo and the
	//      typical contributor has an SSH key registered with GitHub. HTTPS to
	//      a private repo only works when the shell has credentials configured
	//      (GH_TOKEN env, credential helper, or a token in the URL), so it's
	//      not a safe default for a fresh clone.
	//
	// Use cases:
	//   Default (SSH):                    grunt bp_rest
	//   CI runner with token, no key:     GIT_PROTOCOL=https grunt bp_rest
	//                                     (caller is responsible for ensuring
	//                                      git credential auth is set up)
	function bbGithubCloneUrl( repo ) {
		var proto = ( process.env.GIT_PROTOCOL || '' ).toLowerCase();
		if ( 'https' === proto ) {
			return 'https://github.com/buddyboss/' + repo + '.git';
		}
		return 'git@github.com:buddyboss/' + repo + '.git';
	}

	// Node 14 (.nvmrc) only ships as an x86_64 build, so on Apple silicon Grunt runs
	// under Rosetta. There `/usr/bin/git` is an xcrun shim that fails to load the
	// arm64-only libxcrun. Put the real git binary first so every `exec` git call works.
	if ( 'darwin' === process.platform && 'x64' === process.arch ) {
		[ '/Library/Developer/CommandLineTools/usr/bin', '/Applications/Xcode.app/Contents/Developer/usr/bin' ].some( function ( dir ) {
			if ( require( 'fs' ).existsSync( dir + '/git' ) ) {
				process.env.PATH = dir + ':' + process.env.PATH;
				return true;
			}
			return false;
		} );
	}

	var sass      = require( 'node-sass' ),
		SOURCE_DIR = 'src/',
		BUILD_DIR  = 'buddyboss-platform/',

		BP_CSS = [
			'**/*.css',
			'!**/*.min.css',
			'!**/vendor/**/*.css',
			'!**/endpoints/**/*.css'
		],

		// CSS exclusions, for excluding files from certain tasks, e.g. rtlcss.
		BP_EXCLUDED_CSS = [
			'!**/*-rtl.css',
			// '!bboss-forums/**/*.css',
			'!**/endpoints/**/*.css'
		],

		BP_JS = [
			'**/*.js',
			'!**/*.min.js',
			// '!bboss-forums/**/*.js',
			'!**/vendor/**/*.js',
			'!**/endpoints/**/*.js'
		],

		BP_EXCLUDED_MISC = ['!js/**'],

		// SASS generated "Twenty*"" CSS files.
		BP_SCSS_CSS_FILES = [
			// '!bboss-templates/bp-legacy/css/twenty*.css',
			'!bboss-templates/bboss-nouveau/css/buddypress.css',
			'!bboss-templates/bboss-nouveau/buddypress/css/member-blog.css',
			'!bboss-core/admin/css/hello.css',
			'!bboss-core/css/medium-editor-beagle.css',
			'!bboss-core/css/medium-editor.css',
			'!**/endpoints/**/*.css'
		];

	require( 'matchdep' ).filterDev( ['grunt-*', '!grunt-legacy-util'] ).forEach( grunt.loadNpmTasks );
	grunt.util = require( 'grunt-legacy-util' );

	grunt.initConfig(
		{
			pkg: grunt.file.readJSON( 'package.json' ),
			checkDependencies: {
				options: {
					packageManager: 'npm'
				},
				src: {}
			},
			jshint: {
				options: grunt.file.readJSON( '.jshintrc' ),
				grunt: {
					src: ['Gruntfile.js']
				},
				core: {
					expand: true,
					cwd: SOURCE_DIR,
					src: BP_JS.concat(
						[
						'!**/vendor/*.js',
						'!**/lib/*.js',
						'!**/*.min.js',
						'!**/emojione-edited.js',
						'!**/emojionearea-edited.js',
						'!**/node_modules/**/*.js',
						'!**/jquery.atwho.js',
						]
					),

				/**
				 * Limit JSHint's run to a single specified file:
				 *
				 * grunt jshint:core --file=filename.js
				 *
				 * Optionally, include the file path:
				 *
				 * grunt jshint:core --file=path/to/filename.js
				 *
				 * @param {String} filepath
				 * @returns {Bool}
				 */
				filter: function (filepath) {
					var index, file = grunt.option( 'file' );

					// Don't filter when no target file is specified
					if ( ! file) {
						return true;
					}

					// Normalise filepath for Windows
					filepath = filepath.replace( /\\/g, '/' );
					index    = filepath.lastIndexOf( '/' + file );

					// Match only the filename passed from cli
					if (filepath === file || (-1 !== index && index === filepath.length - (file.length + 1))) {
						return true;
					}

					return false;
				}
				}
			},
			sass: {
				options: {
					outputStyle: 'expanded',
					implementation: sass,
					//indentType: 'tab',
					//indentWidth: '1'
				},
				nouveau: {
					cwd: SOURCE_DIR,
					extDot: 'last',
					expand: true,
					ext: '.css',
					flatten: true,
					src: ['bboss-templates/bboss-nouveau/sass/buddypress.scss'],
					dest: SOURCE_DIR + 'bboss-templates/bboss-nouveau/css/'
				},
				member_blog: {
					cwd: SOURCE_DIR,
					extDot: 'last',
					expand: true,
					ext: '.css',
					flatten: true,
					src: ['bboss-templates/bboss-nouveau/sass/member-blog.scss'],
					dest: SOURCE_DIR + 'bboss-templates/bboss-nouveau/buddypress/css/'
				},
				ready_launch: {
					cwd: SOURCE_DIR,
					extDot: 'last',
					expand: true,
					ext: '.css',
					flatten: true,
					src: ['bboss-templates/bboss-nouveau/readylaunch//css/sass/*.scss'],
					dest: SOURCE_DIR + 'bboss-templates/bboss-nouveau/readylaunch/css'
				},
				admin: {
					cwd: SOURCE_DIR,
					extDot: 'last',
					expand: true,
					ext: '.css',
					flatten: true,
					src: [
						'bboss-core/admin/sass/*.scss',
						'!bboss-core/admin/sass/tooltips.scss'
					],
					dest: SOURCE_DIR + 'bboss-core/admin/css/'
				},
				pusher: {
					cwd: SOURCE_DIR,
					expand: true,
					extDot: 'last',
					ext: '.css',
					flatten: true,
					src: ['bboss-integrations/pusher/assets/css/scss/*.scss'],
					dest: SOURCE_DIR + 'bboss-integrations/pusher/assets/css/',
				},
				recaptcha: {
					cwd: SOURCE_DIR,
					expand: true,
					extDot: 'last',
					ext: '.css',
					flatten: true,
					src: ['bboss-integrations/recaptcha/assets/css/scss/*.scss'],
					dest: SOURCE_DIR + 'bboss-integrations/recaptcha/assets/css/',
				},
			},
			rtlcss: {
				options: {
					opts: {
						processUrls: false,
						autoRename: false,
						clean: true
					},
					saveUnmodified: false
				},
				core: {
					expand: true,
					cwd: SOURCE_DIR,
					dest: SOURCE_DIR,
					extDot: 'last',
					ext: '-rtl.css',
					src: BP_CSS.concat( BP_EXCLUDED_CSS, BP_EXCLUDED_MISC )
				}
			},
			checktextdomain: {
				options: {
					correct_domain: false,
					text_domain: ['buddyboss'],
					keywords: [
					'__:1,2d',
					'_e:1,2d',
					'_x:1,2c,3d',
					'_n:1,2,4d',
					'_ex:1,2c,3d',
					'_nx:1,2,4c,5d',
					'esc_attr__:1,2d',
					'esc_attr_e:1,2d',
					'esc_attr_x:1,2c,3d',
					'esc_html__:1,2d',
					'esc_html_e:1,2d',
					'esc_html_x:1,2c,3d',
					'_n_noop:1,2,3d',
					'_nx_noop:1,2,3c,4d'
					]
				},
				files: {
					cwd: SOURCE_DIR,
					src: ['**/*.php', '!vendor/**', '!src/vendor/**'].concat( BP_EXCLUDED_MISC ),
					expand: true
				}
			},
			makepot_grunt: {
				src: {
					options: {
						cwd: SOURCE_DIR,
						domainPath: '/languages',
						exclude: ['node_modules/*'], // List of files or directories to ignore.
						mainFile: 'bp-loader.php',
						potFilename: 'buddyboss.pot',
						potHeaders: { // Headers to add to the generated POT file.
							poedit: true, // Includes common Poedit headers.
							'Last-Translator': 'BuddyBoss <support@buddyboss.com>',
							'Language-Team': 'BuddyBoss <support@buddyboss.com>',
							'report-msgid-bugs-to': 'https://www.buddyboss.com/contact/',
							'x-poedit-keywordslist': true // Include a list of all possible gettext functions.
						},
						type: 'wp-plugin',
						updateTimestamp: true, // Whether the POT-Creation-Date should be updated without other changes.
						updatePoFiles: false // Whether to update PO files in the same directory as the POT file.
					}
				}
			},
			imagemin: {
				core: {
					expand: true,
					cwd: SOURCE_DIR,
					src: ['**/*.{gif,jpg,jpeg,png}'].concat( BP_EXCLUDED_MISC ),
					dest: SOURCE_DIR
				}
			},
			clean: {
				all: [BUILD_DIR],
				bp_rest: [SOURCE_DIR + 'buddyboss-platform-api/'],
				bb_icons: [SOURCE_DIR + 'bboss-templates/bboss-nouveau/icons/bb-icons/'],
				composer: [ BUILD_DIR + 'composer.lock', BUILD_DIR + 'scoper.inc.php', BUILD_DIR + 'apidoc.json' ], // composer.json ships beside vendor/ (wp.org pre-review Jul 21; Plugin Check missing_composer_json_file).
			},
			copy: {
				files: {
					files: [
					{
						cwd: SOURCE_DIR,
						dest: BUILD_DIR,
						dot: true,
						expand: true,
						src: [
							'**',
							'!**/.{svn,git}/**',
							'!**/readylaunch/css/sass/**',
							// includes/Library: git-ignored wrappers of the removed zipstream-php and php-ffmpeg
							// libraries, left behind by `composer scoper` runs from before PROD-11021.
							'!includes/Library/**',
							// WP-CLI Behat test harness: dev-only, never loaded at runtime
							// (Plugin Check flags the shell scripts and the test helpers).
							'!cli/features/**',
							'!cli/bin/**',
							'!cli/utils/behat-tags.php',
							// Dev-only sources and artefacts that nothing reads at runtime
							// (PROD-9562 zip size, re-done from PROD-9826): SCSS sources
							// (the compiled CSS ships), CSS source maps, the WP-CLI command
							// docs and their manifest, and Composer package test suites,
							// docs and metadata. LICENSE files must ship with redistributed
							// code, so they are re-included last (last matching pattern wins).
							'!**/*.scss',
							'!**/*.map',
							'!cli/**/*.md',
							'!cli/commands-manifest.json',
							'!vendor/myclabs/php-enum/src/PHPUnit/**',
							'!vendor/**/tests/**',
							'!vendor/**/test/**',
							'!vendor/**/docs/**',
							'!vendor/**/.github/**',
							'!vendor/**/phpunit.xml*',
							'!vendor/**/README*',
							'!vendor/**/readme*',
							'!vendor/**/CHANGELOG*',
							'!vendor/**/*.md',
							'!vendor/**/composer.json',
							'vendor/**/LICENSE*'
						].concat( BP_EXCLUDED_MISC )
					},
					{
						dest: BUILD_DIR,
						dot: true,
						expand: true,
						src: ['composer.json', '!CLAUDE.md']
					}
					]
				},
				bp_rest_components: {
					cwd: SOURCE_DIR + 'buddyboss-platform-api/includes/',
					dest: SOURCE_DIR,
					dot: true,
					expand: true,
					src: [
					'**/bboss-activity/**',
					'**/bboss-blogs/**',
					'**/bboss-forums/**',
					'**/bboss-friends/**',
					'**/bboss-groups/**',
					'**/bboss-invites/**',
					'**/bboss-media/**',
					// bp-document / bp-video are NOT imported: the components
					// moved from Platform to the buddyboss-addons plugin, which
					// ships their REST controllers. Re-importing them here would
					// silently recreate the directories we deleted (same
					// rationale as the LearnDash exclusion below, PROD-9792).
					'**/bboss-members/**',
					'**/bboss-messages/**',
					'**/bboss-moderation/**',
					'**/bboss-notifications/**',
					'**/bboss-settings/**',
					'**/bboss-xprofile/**',
					'**/bboss-integrations/**',
					// Do NOT re-import any LearnDash REST files. The LD
					// integration was extracted from Platform in PROD-9792
					// and now lives in the buddyboss-learndash addon plugin.
					// The platform-api repo still ships its own copy of the
					// LD REST controller at
					// buddyboss-platform-api/includes/bboss-integrations/learndash/
					// — without this exclusion `grunt bp_rest` would sweep
					// that file back into src/bboss-integrations/learndash/
					// and silently recreate the directory we deleted.
					'!**/bboss-integrations/learndash/**'
					],
					options: {
						process : function( content ) {
							return content.replace( /\, 'buddypress'/g, ', \'buddyboss\'' ); // update text-domain.
						}
					}
				},
				bp_rest_core: {
					cwd: SOURCE_DIR + 'buddyboss-platform-api/includes/',
					dest: SOURCE_DIR + 'bboss-core/classes/',
					dot: true,
					expand: true,
					flatten: true,
					filter: 'isFile',
					src: [
					'**',
					'!actions.php',
					'!filters.php',
					'!functions.php',
					'!**/bboss-activity/**',
					'!**/bboss-blogs/**',
					'!**/bboss-forums/**',
					'!**/bboss-friends/**',
					'!**/bboss-groups/**',
					'!**/bboss-invites/**',
					'!**/bboss-media/**',
					'!**/bp-document/**',
					'!**/bp-video/**',
					'!**/bboss-members/**',
					'!**/bboss-messages/**',
					'!**/bboss-moderation/**',
					'!**/bboss-notifications/**',
					'!**/bboss-settings/**',
					'!**/bboss-xprofile/**',
					'!**/bboss-integrations/**',
					// Reactions REST endpoint lives under the new feature
					// directory layout (`src/bboss-features/community/reactions/classes/`).
					// Excluded here so the flatten-to-bp-core sweep doesn't
					// recreate a stale duplicate at `bboss-core/classes/`. See
					// the dedicated `bp_rest_reactions` task below.
					'!**/class-bboss-rest-reactions-endpoint.php'
					],
					options: {
						process : function( content ) {
							return content.replace( /\, 'buddypress'/g, ', \'buddyboss\'' ); // update text-domain.
						}
					}
				},
				bp_rest_reactions: {
					// The reactions feature is the first one fully migrated to the
					// feature-based architecture (`src/bboss-features/community/reactions/`).
					// Its REST controller belongs alongside the rest of the feature's
					// classes, not in the legacy `bboss-core/classes/` flat namespace.
					// Source path mirrors where buddyboss-platform-api stores it
					// today: `bp-components/classes/`. If the API repo moves the file,
					// update `cwd`/`src` here and the matching exclusion in `bp_rest_core`.
					cwd: SOURCE_DIR + 'buddyboss-platform-api/includes/bp-components/classes/',
					dest: SOURCE_DIR + 'bboss-features/community/reactions/classes/',
					expand: true,
					flatten: true,
					filter: 'isFile',
					src: ['class-bboss-rest-reactions-endpoint.php'],
					options: {
						process : function( content ) {
							return content.replace( /\, 'buddypress'/g, ', \'buddyboss\'' ); // update text-domain.
						}
					}
				},
				bp_rest_performance: {
					cwd: SOURCE_DIR + 'buddyboss-platform-api/Performance/',
					dest: SOURCE_DIR + 'bboss-performance/classes/',
					expand: true,
					src: '**',
					options: {
						process : function( content ) {
							return content.replace( /\, 'buddypress'/g, ', \'buddyboss\'' ); // update text-domain.
						}
					}
				},
				bp_rest_mu: {
					cwd: SOURCE_DIR + 'buddyboss-platform-api/MuPlugin/',
					dest: SOURCE_DIR + 'bboss-performance/mu-plugins/',
					expand: true,
					src: '**',
					options: {
						process : function( content ) {
							return content.replace( /\, 'buddypress'/g, ', \'buddyboss\'' ); // update text-domain.
						}
					}
				},
				bb_icons: {
					cwd: SOURCE_DIR + 'bboss-templates/bboss-nouveau/icons/bb-icons/output/',
					dest: SOURCE_DIR + 'bboss-templates/bboss-nouveau/icons/',
					dot: true,
					expand: true,
					src: [
						'css/**',
						'fonts/**',
						'!example.html',
						'font-map.json',
						'!svg/**',
					],
				},
			},
			uglify: {
				core: {
					cwd: SOURCE_DIR,
					dest: SOURCE_DIR,
					extDot: 'last',
					expand: true,
					ext: '.min.js',
					src: BP_JS.concat(
						[
							'!**/vendor/*.js',
							'!**/lib/*.js',
							'!**/*.min.js',
							'!**/node_modules/**/*.js',
							'!**/endpoints/**/*.js',
							'!**/js/lib/Chart.js',
							'!**/js/blocks/**/*.js',
							'!**/bboss-core/admin/bboss-settings/**/*.js',
							'!**/bboss-core/blocks/**/*.js',
							'!**/js/admin/**/*.js',
						]
					)
				}
			},
			stylelint: {
				css: {
					options: {
						configFile: '.stylelintrc',
						format: 'css'
					},
					expand: true,
					cwd: SOURCE_DIR,
					src: BP_CSS.concat(
						BP_EXCLUDED_CSS,
						BP_EXCLUDED_MISC,
						BP_SCSS_CSS_FILES,
						[
							'!**/*.min.css',
							'!**/admin/**/*.css',
							'!**/emojionearea-edited.css',
							'!**/pusher/**/*.css',
							'!**/recaptcha/**/*.css',
							'!**/endpoints/**/*.css',
							'!**/readylaunch/**/*.css',
							'!**/js/blocks/**/*.css',
							'!**/js/admin/**/*.css',
							'!**/bboss-core/admin/bboss-settings/**/*.css',
							'!**/bboss-core/blocks/**/*.css'
						]
					)
				},
				scss: {
					options: {
						configFile: '.stylelintrc',
						format: 'scss'
					},
					expand: true,
					cwd: SOURCE_DIR,
					src: [
						'**/*.scss',
						'!**/vendors/**/*.scss',
						'!bboss-templates/bboss-nouveau/common-styles/_codemirror.scss'
					]
				}
			},
			cssmin: {
				minify: {
					cwd: SOURCE_DIR,
					dest: SOURCE_DIR,
					extDot: 'last',
					expand: true,
					ext: '.min.css',
					src: BP_CSS
				},
				rtl: {
					cwd: SOURCE_DIR,
					dest: SOURCE_DIR,
					extDot: 'last',
					expand: true,
					ext: '.min.css',
					src: [
						'**/*-rtl.css',
						'!**/*.min.css',
						'!**/vendor/**/*.css',
						'!**/endpoints/**/*.css'
					]
				}
			},
			phpunit: {
				'default': {
					cmd: 'phpunit',
					args: ['-c', 'phpunit.xml.dist']
				},
				'multisite': {
					cmd: 'phpunit',
					args: ['-c', 'tests/phpunit/multisite.xml']
				},
				'codecoverage': {
					cmd: 'phpunit',
					args: ['-c', 'tests/phpunit/codecoverage.xml']
				}
			},
			exec: {
				options: {
					maxBuffer: 1024 * 1024 * 10, // 10MB buffer (global default)
					timeout: 600000 // 10 minutes (global default for all exec tasks)
				},
				build_blocks: {
					command: 'npm run build:block:core',
					cwd: '.',
					stdout: true
				},
				build_admin: {
					command: 'npm run build:admin',
					cwd: '.',
					stdout: true
				},
				cli: {
					command: 'git add . && git commit -am "grunt release build"',
					cwd: '.',
					stdout: false
				},
				init_build_dir_git: {
					command: 'mkdir -p buddyboss-platform && cd buddyboss-platform && git init && git remote add origin $(git -C .. remote get-url origin) && git fetch origin production && git checkout -B production origin/production && cd ..',
					cwd: '.',
					stdout: true
				},
				// Local-only counterpart to `init_build_dir_git`. Used by
				// the `build_test` task — creates the buddyboss-platform/
				// directory the rest of the build flow expects to exist,
				// WITHOUT any git initialisation, remote fetch, or branch
				// checkout. The empty build dir + copy:files + compress
				// steps that follow are purely filesystem operations, so
				// they work fine on a plain directory. No `.git` means
				// `empty_build_dir`'s find pattern has nothing to skip —
				// files just get removed cleanly.
				init_build_dir_clean: {
					command: 'mkdir -p buddyboss-platform',
					cwd: '.',
					stdout: true
				},
				empty_build_dir: {
					command: 'cd buddyboss-platform && find . -not -path "./.git*" -not -name "." -not -name ".." -delete && cd ..',
					cwd: '.',
					stdout: true
				},
				commit_build_to_mothership_release: {
					command: 'cd buddyboss-platform && git add . && git commit -m "Production build - $(date)" && git push origin production && cd ..',
					cwd: '.',
					stdout: true
				},

				rest_api: {
					command: 'git clone ' + bbGithubCloneUrl( 'buddyboss-platform-api' ),
					cwd: SOURCE_DIR,
					stdout: false
				},
				rest_performance: {
					command: 'git clone ' + bbGithubCloneUrl( 'buddyboss-platform-api' ),
					cwd: SOURCE_DIR,
					stdout: false
				},
				fetch_bb_icons: {
					command: 'git clone ' + bbGithubCloneUrl( 'bb-icons' ),
					cwd: SOURCE_DIR + 'bboss-templates/bboss-nouveau/icons/',
					stdout: false,
				},
				composer: {
					command: 'composer update; composer scoper;',
					cwd: SOURCE_DIR,
					stdout: false
				},
				// WP-CLI makepot with header fixing.
				// Exclude the compiled React bundles under bboss-settings/*/build/* — they
				// are minified single-line files that blow up WP-CLI's peast JS parser
				// (memory exhaustion) and only duplicate the source strings. The admin
				// React *source* (js/admin/*) IS scanned so its strings reach
				// translators; js/blocks/* stays out of scope here. WP_CLI_PHP_ARGS
				// raises the memory limit as a safety net for other large JS.
				makepot_wp: {
					command: 'WP_CLI_PHP_ARGS="-d memory_limit=512M" wp i18n make-pot src/ src/languages/buddyboss.pot --domain=buddyboss --ignore-domain --exclude="node_modules/*, vendor/*, src/vendor/*, js/blocks/*, bboss-core/admin/bboss-settings/*/build/*"',
					cwd: '.',
					stdout: true
				},
				// Admin React translations: write the per-handle string manifest the
				// runtime serves the React admin from (bboss-core/admin/bboss-admin-script-translations.php).
				// No JSON files are generated: the runtime reads the `buddyboss` catalog PHP
				// loaded, so the bundled .po/.mo files stay the only translation source.
				admin_js_i18n: {
					command: 'node bin/admin-js-i18n.js',
					cwd: '.',
					stdout: true
				},
				// Fix POT file headers to match grunt-wp-i18n format
				fix_wp_cli_headers: {
					command: 'node bin/fix-wp-cli-headers.js',
					cwd: '.',
					stdout: true
				}
			},
			jsvalidate: {
				options: {
					globals: {},
					esprimaOptions: {},
					verbose: false
				},
				src: {
					files: {
						src: [
							SOURCE_DIR + '/**/*.js',
							'!**/*.min.js',
							'!**/emojione-edited.js',
							'!**/emojionearea-edited.js',
							'!**/vendor/**/*.js',
							'!**/node_modules/**/*.js',
							'!**/endpoints/**/*.js',
							'!**/js/lib/Chart.js',
							'!' + SOURCE_DIR + 'js/**/*.js',
							'!' + SOURCE_DIR + 'bboss-core/admin/bboss-settings/**/*.js',
							'!' + SOURCE_DIR + 'bboss-core/blocks/**/*.js'
						].concat( BP_EXCLUDED_MISC )
					}
				}
			},
			compress: {
				main: {
					options: {
						archive: 'buddyboss-platform-plugin.zip'
					},
					files: [{
						src: BUILD_DIR + '**',
						dest: '.'
					}]
				}
			},
			apidoc: {
				api: {
					src: SOURCE_DIR,
					dest: SOURCE_DIR + 'endpoints/',
					options : {
						includeFilters: ['.*\\.php$'],
						excludeFilters : ['assets/', 'bin/','languages/', 'node_modules/', 'vendor/', 'src/vendor/', 'src/bboss-core/admin/js/lib/'],
					},
				}
			},
			json2php: {
				convert: {
					expand: true,
					cwd: SOURCE_DIR + 'bboss-templates/bboss-nouveau/icons/',
					dest: SOURCE_DIR + 'bboss-templates/bboss-nouveau/icons/',
					ext: '.php',
					src: [
						'font-map.json'
					]
				}
			},
			'string-replace': {
				dist: {
					files: [{
						// readme.txt carries the version in its Upgrade Notice heading.
						src: [ '**/*.php', 'src/readme.txt' ],
						expand: true,
					}],
					options: {
						replacements: [{
							pattern: /\[BBVERSION]/g,
							replacement: '<%= pkg.BBVersion %>'
						}]
					}
				},
				'icon-translate': {
					files: [{
						src: SOURCE_DIR + 'bboss-templates/bboss-nouveau/icons/font-map.php',
						expand: true,
					}],
					options: {
						replacements: [
							{
								pattern: /return/g,
								replacement: '$bb_icons_data ='
							}
						]
					}
				}
			}
		}
	);

	/**
	 * Register tasks.
	 */
	// Fetch bb icons.
	grunt.registerTask(
		'fetch_bb_icons',
		[
			'clean:bb_icons',
			'exec:fetch_bb_icons',
			'copy:bb_icons',
			'clean:bb_icons',
			'json2php',
			'string-replace:icon-translate',
			'rtlcss',
			'cssmin'
		]
	);

	// WP-CLI makepot task with grunt-wp-i18n compatible headers
	grunt.registerTask('makepot', ['exec:makepot_wp', 'exec:fix_wp_cli_headers', 'exec:admin_js_i18n']);

	grunt.registerTask('pre-commit', ['checkDependencies', 'jsvalidate', 'jshint', 'stylelint']);
	grunt.registerTask('webpack', ['exec:build_blocks', 'exec:build_admin']);
	grunt.registerTask('src', ['checkDependencies', 'jsvalidate', 'jshint', 'stylelint', 'webpack', 'sass', 'rtlcss', 'checktextdomain', /*'imagemin',*/ 'uglify', 'cssmin:minify', 'cssmin:rtl', 'makepot']);
	// Re-imports the REST controllers from the buddyboss-platform-api repo, which is
	// their source of truth: `copy:bp_rest_*` runs API `includes/` -> Platform `src/`,
	// so anything hand-edited in a generated file here is overwritten on the next run.
	//
	// RELEASE PAIRING - read before tagging. This task is deliberately NOT part of
	// `release`, `build` or `default` (see `release` below for why), so a REST fix that
	// lives only in the API repo is absent from the Platform artefact customers install
	// until someone runs this. When a change spans both repos, the two must be tagged
	// together and this task must be run on the Platform branch first:
	//
	//   1. Merge and tag buddyboss-platform-api.
	//   2. On the Platform release branch: `grunt bp_rest`.
	//   3. Commit the regenerated `src/**` copies with the release.
	//   4. Only then bump the Platform version and tag.
	//
	// Skipping step 2 ships Platform's previous copies. Nothing fails: the generated
	// classes are valid, the routes register, and the standalone API plugin (which most
	// test sites run) masks the difference entirely, so the gap only shows on sites
	// running Platform without it.
	grunt.registerTask('bp_rest', ['clean:bp_rest', 'exec:rest_api', 'copy:bp_rest_components', 'copy:bp_rest_core', 'copy:bp_rest_reactions', 'clean:bp_rest', 'apidoc' ]);
	grunt.registerTask('bp_performance', ['clean:bp_rest', 'exec:rest_performance', 'copy:bp_rest_performance', 'copy:bp_rest_mu', 'clean:bp_rest']);

	// Build task: Creates production build in BUILD_DIR, initializes git, performs build operations, then commits to production
	grunt.registerTask('build', ['string-replace:dist', 'exec:composer', 'clean:all', 'exec:init_build_dir_git', 'exec:empty_build_dir', 'copy:files', 'clean:composer', 'exec:commit_build_to_mothership_release', 'compress', 'clean:all']);

	// Build-test task: identical to `build` except it never touches the
	// production branch — no git init, no fetch, no checkout, no commit,
	// no push. Produces the same `buddyboss-platform-plugin.zip` as
	// `build` so QA can ship the artefact to staging without altering
	// the canonical release branch. Use this for ad-hoc test builds,
	// CI dry-runs, or local "what would the next release look like"
	// inspection. Steps:
	//   1. string-replace:dist             — substitute [BBVERSION] etc.
	//   2. exec:composer                   — install prod composer deps
	//   3. clean:all                       — wipe any prior build artefact
	//   4. exec:init_build_dir_clean       — `mkdir -p buddyboss-platform/` (NO git)
	//   5. exec:empty_build_dir            — clear any leftover files (no .git to skip — fine)
	//   6. copy:files                      — stage built sources
	//   7. clean:composer                  — drop dev composer state from the staged dir
	//   8. compress                        — zip → buddyboss-platform-plugin.zip
	//   9. clean:all                       — final tidy
	grunt.registerTask('build_test', ['string-replace:dist', 'exec:composer', 'clean:all', 'exec:init_build_dir_clean', 'exec:empty_build_dir', 'copy:files', 'clean:composer', 'compress', 'clean:all']);

	// `bp_rest` is intentionally absent from this chain, and from `build` and `default`.
	// It is not an oversight, and adding it would make releases less reproducible, not
	// more: `exec:rest_api` does a bare `git clone` of a PRIVATE repo, so it (a) needs an
	// SSH key or GH_TOKEN on whatever machine cuts the release and turns a credential
	// problem into a failed release, and (b) clones that repo's DEFAULT BRANCH at the
	// moment the task runs - not a tag - so the same Platform commit would produce a
	// different artefact depending on when it was built, and could sweep in unreleased
	// API work. It also rewrites tracked files under `src/` mid-build, which would leave
	// the shipped zip differing from the tagged tree.
	// Run `grunt bp_rest` as a reviewable commit on the branch instead - see its
	// RELEASE PAIRING note above.
	grunt.registerTask('release', ['src', 'build']);

	// Testing tasks.
	grunt.registerMultiTask(
		'phpunit',
		'Runs PHPUnit tests, including the ajax and multisite tests.',
		function () {
			grunt.util.spawn(
				{
					args: this.data.args,
					cmd: this.data.cmd,
					opts: {stdio: 'inherit'}
				},
				this.async()
			);
		}
	);

	grunt.registerTask( 'test', 'Run all unit test tasks.', ['phpunit:default', 'phpunit:multisite'] );

	grunt.registerTask( 'jstest', 'Runs all JavaScript tasks.', ['jsvalidate', 'jshint'] );

	// Travis CI Tasks.
	grunt.registerTask( 'travis:grunt', 'Runs Grunt build task.', ['src'] );
	grunt.registerTask( 'travis:phpunit', ['jsvalidate', 'jshint', 'checktextdomain', 'test'] );
	grunt.registerTask( 'travis:codecoverage', 'Runs PHPUnit tasks with code-coverage generation.', ['phpunit:codecoverage'] );

	// Patch task.
	grunt.renameTask( 'patch_wordpress', 'patch' );

	// Default task.
	grunt.registerTask( 'default', ['src'] );
};
