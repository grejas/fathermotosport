import { useId } from "react";

/**
 * Casco de pista con gorro de Papá Noel: ilustración propia (SVG, sin imágenes ni
 * marcas), blanco perla con franjas roja y verde y el número 24 (Nochebuena).
 * Decorativo: aria-hidden. Los ids de los degradados son únicos por instancia.
 */
export function CascoSanta({ className }: { className?: string }) {
  const id = useId().replace(/:/g, "");
  return (
    <svg aria-hidden viewBox="0 0 260 230" className={className}>
      <defs>
      <linearGradient id={`${id}sh`} x1="0" y1="0" x2="1" y2="1"><stop offset="0" stopColor="#FFFFFF"/><stop offset=".55" stopColor="#E9ECF1"/><stop offset="1" stopColor="#9AA1AC"/></linearGradient>
      <linearGradient id={`${id}vi`} x1="0" y1="0" x2="1" y2="1"><stop offset="0" stopColor="#3a4250"/><stop offset=".5" stopColor="#11141a"/><stop offset="1" stopColor="#05060a"/></linearGradient>
      <linearGradient id={`${id}ir`} x1="0" y1="0" x2="1" y2="0"><stop offset="0" stopColor="#2E6BFF" stopOpacity=".35"/><stop offset=".45" stopColor="#7A3CFF" stopOpacity=".25"/><stop offset=".8" stopColor="#E8C766" stopOpacity=".5"/><stop offset="1" stopColor="#E8C766" stopOpacity=".2"/></linearGradient>
      <linearGradient id={`${id}ha`} x1="0" y1="0" x2="1" y2="1"><stop offset="0" stopColor="#FF4458"/><stop offset="1" stopColor="#A3001A"/></linearGradient>
      <radialGradient id={`${id}fu`} cx=".4" cy=".35" r=".7"><stop offset="0" stopColor="#fff"/><stop offset="1" stopColor="#DCE6F0"/></radialGradient>
      </defs>
      <ellipse cx="132" cy="214" rx="92" ry="9" fill="#000" opacity=".45"/>
      <path d="M196 92 L238 104 L214 122 Z" fill="#14161b"/>
      <path d="M44 150 C34 100 62 52 122 44 C182 38 222 76 220 132 C219 156 212 174 200 186 L84 196 C64 194 50 176 44 150 Z" fill={`url(#${id}sh)`}/>
      <path d="M70 66 C120 44 186 52 214 100" fill="none" stroke="#E8001D" strokeWidth="12" strokeLinecap="round"/>
      <path d="M66 78 C120 56 182 64 210 112" fill="none" stroke="#1F9D55" strokeWidth="6" strokeLinecap="round"/>
      <path d="M120 150 C150 146 190 140 218 130 C217 150 212 166 204 176 C170 178 140 170 120 150 Z" fill="#E8001D" opacity=".9"/>
      <path d="M52 164 C70 176 120 182 200 172 L200 186 L84 196 C68 194 58 182 52 164 Z" fill="#14161b"/>
      <g fill="#0a0a0a"><rect x="58" y="146" width="16" height="4" rx="2"/><rect x="60" y="154" width="16" height="4" rx="2"/></g>
      <path d="M48 116 C54 86 82 70 124 70 C152 70 166 86 160 108 C155 126 134 134 104 134 L54 138 C48 132 46 124 48 116 Z" fill={`url(#${id}vi)`}/>
      <path d="M48 116 C54 86 82 70 124 70 C152 70 166 86 160 108 C155 126 134 134 104 134 L54 138 C48 132 46 124 48 116 Z" fill={`url(#${id}ir)`}/>
      <path d="M62 100 C74 84 96 78 122 78" fill="none" stroke="#fff" strokeOpacity=".55" strokeWidth="5" strokeLinecap="round"/>
      <circle cx="168" cy="118" r="9" fill="#14161b"/><circle cx="168" cy="118" r="4" fill="#E8C766"/>
      <path d="M96 54 C120 46 150 46 170 54" fill="none" stroke="#fff" strokeOpacity=".0" strokeWidth="5" strokeLinecap="round"/>
      <text x="186" y="160" fontFamily="Arial Black,Arial" fontWeight="900" fontSize="24" fill="#FFFFFF" textAnchor="middle" transform="rotate(-6 186 160)">24</text>
      <path d="M78 62 C90 22 140 4 182 18 C214 30 236 62 242 112 C232 108 222 78 204 60 C196 54 186 50 178 50 C150 42 110 46 78 62 Z" fill={`url(#${id}ha)`}/>
      <path d="M150 22 C180 26 214 46 232 92" fill="none" stroke="#fff" strokeOpacity=".18" strokeWidth="5" strokeLinecap="round"/>
      <g fill={`url(#${id}fu)`}>
      <path d="M70 64 C110 40 160 36 192 50 C200 54 200 70 190 70 C160 58 112 62 80 82 C68 88 60 72 70 64 Z"/>
      <circle cx="76" cy="72" r="10"/><circle cx="94" cy="62" r="10"/><circle cx="114" cy="55" r="10"/><circle cx="136" cy="51" r="10"/><circle cx="158" cy="51" r="10"/><circle cx="178" cy="55" r="10"/><circle cx="192" cy="61" r="9"/>
      </g>
      <circle cx="242" cy="116" r="14" fill={`url(#${id}fu)`}/>
      <circle cx="237" cy="111" r="4" fill="#fff"/>
    </svg>
  );
}
