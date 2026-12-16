// Normalizza le icone in assets/icons: npm run icons
// Dopo un export dal Figma: salva il file in assets/icons/{gruppo}/{nome}.svg e lancia lo script.
//   - toglie width e height (la dimensione si decide da CSS), tiene il viewBox
//   - ogni colore diventa currentColor (il colore si decide da CSS)
//   - toglie metadati, ID e commenti
export default {
	multipass: true,
	plugins: [
		{ name: 'preset-default', params: { overrides: { removeViewBox: false } } },
		'removeDimensions',
		{ name: 'convertColors', params: { currentColor: true } },
	],
}
