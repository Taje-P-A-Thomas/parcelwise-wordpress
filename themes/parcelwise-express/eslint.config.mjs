import js from '@eslint/js';
import globals from 'globals';

export default [
	{ ignores: [ 'node_modules/', 'vendor/', 'dist/' ] },
	js.configs.recommended,
	{
		files: [ 'assets/**/*.js' ],
		languageOptions: {
			ecmaVersion: 2020,
			sourceType: 'script',
			globals: globals.browser,
		},
	},
	{
		files: [ '*.mjs' ],
		languageOptions: { sourceType: 'module', globals: globals.node },
	},
];
