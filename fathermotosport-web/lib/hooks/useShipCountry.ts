"use client";

import { useEffect, useState } from "react";
import { getPreferredShipCountry, setPreferredShipCountry } from "@/lib/utils/shipCountry";

/** País de envío preferido, sincronizado entre componentes (ficha, carrito, checkout). */
export function useShipCountry(fallback = "US"): [string, (code: string) => void] {
  const [country, setCountry] = useState<string>(fallback);
  useEffect(() => {
    const sync = () => setCountry(getPreferredShipCountry() ?? fallback);
    sync();
    window.addEventListener("fms-ship-country", sync);
    return () => window.removeEventListener("fms-ship-country", sync);
  }, [fallback]);
  const change = (code: string) => {
    setCountry(code);
    setPreferredShipCountry(code);
  };
  return [country, change];
}
