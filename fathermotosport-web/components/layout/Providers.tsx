"use client";

import { useEffect, useRef, useState, type ReactNode } from "react";
import { useParams } from "next/navigation";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { Toaster } from "react-hot-toast";
import { LazyMotion, domAnimation } from "framer-motion";
import { useAuthStore } from "@/store/authStore";

export function Providers({ children }: { children: ReactNode }) {
  const [queryClient] = useState(
    () =>
      new QueryClient({
        defaultOptions: {
          queries: { staleTime: 60_000, retry: 1, refetchOnWindowFocus: false },
        },
      })
  );

  // Los productos llegan traducidos según el idioma de la página. Al cambiar de idioma
  // se descarta lo cacheado, para no mostrar un nombre o una ficha en el idioma anterior.
  const { locale } = useParams<{ locale?: string }>() ?? {};
  const idiomaPrevio = useRef(locale);
  useEffect(() => {
    if (idiomaPrevio.current !== locale) {
      idiomaPrevio.current = locale;
      queryClient.removeQueries();
    }
  }, [locale, queryClient]);

  // Refresca el usuario DESPUÉS de que Zustand rehidrate desde localStorage.
  // Antes se leía isAuth en el primer render, cuando todavía era false porque la
  // rehidratación ocurre después: /auth/me nunca se llamaba y el perfil quedaba vacío.
  useEffect(() => {
    const refrescarSiHaySesion = () => {
      const { isAuth, refreshUser } = useAuthStore.getState();
      if (isAuth) refreshUser();
    };

    // Si la rehidratación ya ocurrió, onFinishHydration no volverá a dispararse.
    if (useAuthStore.persist.hasHydrated()) {
      refrescarSiHaySesion();
    }

    return useAuthStore.persist.onFinishHydration(refrescarSiHaySesion);
  }, []);

  return (
    <QueryClientProvider client={queryClient}>
      {/* Animaciones con el paquete liviano de framer-motion (m + domAnimation): baja
          ~80 KB de JavaScript en cada página. strict avisa si alguien usa <motion.*>. */}
      <LazyMotion features={domAnimation} strict>
        {children}
      </LazyMotion>
      <Toaster
        position="bottom-right"
        toastOptions={{
          style: {
            background: "#141414",
            color: "#F5F5F5",
            border: "1px solid rgba(255,255,255,0.1)",
          },
          success: { iconTheme: { primary: "#E8001D", secondary: "#fff" } },
        }}
      />
    </QueryClientProvider>
  );
}
