import type { Config } from "tailwindcss";

const config: Config = {
  content: [
    "./app/**/*.{js,ts,jsx,tsx,mdx}",
    "./components/**/*.{js,ts,jsx,tsx,mdx}",
    "./animations/**/*.{js,ts,jsx,tsx,mdx}",
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          red: "#E8001D",
          // Rojo para TEXTO chico sobre fondo oscuro: #E8001D da 3,9:1 y WCAG pide 4,5:1.
          "red-text": "#FF3B4E",
          gold: "#C9A84C",
          carbon: "#0A0A0A",
          dark: "#111111",
          card: "#141414",
          white: "#F5F5F5",
          muted: "#888888",
        },
        cat: {
          helmets: "#E8001D",
          gloves: "#6C63FF",
          boots: "#00C897",
          jackets: "#FF7A00",
          parts: "#C9A84C",
          accs: "#00B4D8",
        },
      },
      fontFamily: {
        sans: ["var(--font-inter)", "system-ui", "sans-serif"],
      },
      animation: {
        float: "float 6s ease-in-out infinite",
        "pulse-red": "pulse-red 2s ease-in-out infinite",
        marquee: "marquee 30s linear infinite",
        "fade-in": "fade-in 0.6s ease-out forwards",
        "slide-up": "slide-up 0.6s ease-out forwards",
        "flash-shine": "flash-shine 3.5s ease-in-out infinite",
        "flash-glow": "flash-glow 1.6s ease-in-out infinite",
      },
      keyframes: {
        float: {
          "0%, 100%": { transform: "translateY(0)" },
          "50%": { transform: "translateY(-12px)" },
        },
        "pulse-red": {
          "0%, 100%": { opacity: "1", boxShadow: "0 0 0 0 rgba(232,0,29,0.6)" },
          "50%": { opacity: "0.7", boxShadow: "0 0 0 8px rgba(232,0,29,0)" },
        },
        marquee: {
          "0%": { transform: "translateX(0)" },
          "100%": { transform: "translateX(-50%)" },
        },
        "fade-in": {
          "0%": { opacity: "0" },
          "100%": { opacity: "1" },
        },
        "slide-up": {
          "0%": { opacity: "0", transform: "translateY(24px)" },
          "100%": { opacity: "1", transform: "translateY(0)" },
        },
        "flash-shine": {
          "0%": { transform: "translateX(-120%)" },
          "60%, 100%": { transform: "translateX(120%)" },
        },
        "flash-glow": {
          "0%, 100%": { boxShadow: "0 0 0 0 rgba(201,168,76,0.55)", transform: "scale(1)" },
          "50%": { boxShadow: "0 0 18px 4px rgba(201,168,76,0.15)", transform: "scale(1.06)" },
        },
      },
      boxShadow: {
        "red-glow": "0 0 24px rgba(232,0,29,0.35)",
        "gold-glow": "0 0 24px rgba(201,168,76,0.30)",
        card: "0 8px 24px rgba(0,0,0,0.4)",
        "card-hover": "0 16px 40px rgba(0,0,0,0.55)",
      },
    },
  },
  plugins: [require("@tailwindcss/typography")],
};

export default config;
