const MiniCssExtractPlugin  = require('mini-css-extract-plugin');
const CssMinimizerPlugin = require('css-minimizer-webpack-plugin');
const path = require('path');

module.exports = {
	mode: process.env.NODE_ENV === 'production' ? 'production' : 'development',
	entry: './src/assets/js/main.js',
	plugins: [new MiniCssExtractPlugin ()],
	output: {
		filename: 'main.js',
		path: path.resolve(__dirname, 'dist')
	},
	module: {
		rules: [
			{
				test: /\.(scss)$/,
				use: [
					{
						loader: MiniCssExtractPlugin.loader
					},
					{
						loader: 'css-loader'
					},
					{
						loader: 'postcss-loader',
						options: {
							postcssOptions: {
								plugins: () => [
									require('autoprefixer')
								]
							}
						}
					},
					{
						loader: 'sass-loader'
					}
				]
			},
		]
	},
	optimization: {
		minimizer: [
			// '...' keeps webpack's default JS minifier alongside the CSS one
			'...',
			new CssMinimizerPlugin(),
		],
	},
	// Size limits are measured before compression. main.css and main.js
	// together are ~340 KB on disk but only ~67 KB gzipped over the wire,
	// so allow 400 KB combined; each file keeps webpack's 244 KB default.
	performance: {
		maxEntrypointSize: 400 * 1024,
	},
}