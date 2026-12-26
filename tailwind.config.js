/** @type {import('tailwindcss').Config} */
// Palette borrowed from the ULI site (github.com/Qabotech/ULI):
//   forest green #38783a (primary), gold #f3b603 (accent), deep blue #386f86,
//   brick red #bf3f2e (danger). Font: Cairo (Arabic + Latin), Inter for English.
export default {
    content: ['./resources/**/*.blade.php', './resources/**/*.js', './resources/**/*.vue'],
    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#eef6ee',
                    100: '#d6ead6',
                    200: '#acd4ad',
                    300: '#7db87f',
                    400: '#549a56',
                    500: '#38783a', // ULI --F-c-
                    600: '#2f6531',
                    700: '#265127',
                    800: '#1d3e1e',
                    900: '#142b15',
                },
                gold: {
                    50: '#fef9e6',
                    100: '#fdefbf',
                    300: '#f8d55c',
                    400: '#f5c52e',
                    500: '#f3b603', // ULI --G-c
                    600: '#cfa81d', // ULI sup gold
                    700: '#a3820f',
                },
                ocean: {
                    100: '#d9e8ee',
                    500: '#386f86', // ULI --B-c
                    700: '#1e404e', // ULI hover
                },
                brick: {
                    100: '#f6dcd8',
                    500: '#bf3f2e', // ULI --R-c
                    700: '#8e2e21',
                },
            },
            fontFamily: {
                ar: ['Cairo', 'sans-serif'],
                en: ['Inter', 'Cairo', 'sans-serif'],
            },
            borderRadius: {
                card: '2rem', // ULI .box border-radius: 2em
            },
            boxShadow: {
                card: '7px 7px 10px 0 rgba(0, 0, 0, 0.12)', // softened ULI box shadow
            },
        },
    },
    plugins: [],
};
