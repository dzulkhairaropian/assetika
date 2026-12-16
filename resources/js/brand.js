// Canvas and SVG libraries need resolved colors rather than CSS variable references.
const theme = getComputedStyle(document.documentElement);

export const brandColor = (shade = 500) => theme.getPropertyValue(`--color-brand-${shade}`).trim();
