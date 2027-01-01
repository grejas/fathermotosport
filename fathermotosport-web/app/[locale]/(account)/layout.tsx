import type { Metadata } from "next";
import { AccountShell } from "./AccountShell";

/** Página privada (sesión, carrito o pago): no se indexa ni se siguen sus enlaces. */
export const metadata: Metadata = { robots: { index: false, follow: false } };

export default function AccountLayout({ children }: { children: React.ReactNode }) {
  return <AccountShell>{children}</AccountShell>;
}
