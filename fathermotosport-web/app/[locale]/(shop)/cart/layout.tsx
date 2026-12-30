import type { Metadata } from "next";

/** Página privada (sesión, carrito o pago): no se indexa ni se siguen sus enlaces. */
export const metadata: Metadata = { robots: { index: false, follow: false } };

export default function CartLayout({ children }: { children: React.ReactNode }) {
  return children;
}
