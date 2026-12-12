"use client";

import { useEffect } from "react";
import { registrarLlegada } from "@/lib/attribution";

/** Registra de dónde llegó la visita (una vez por sesión). Ver lib/attribution.ts. */
export function AttributionTracker() {
  useEffect(() => {
    registrarLlegada();
  }, []);
  return null;
}
