import { useSyncExternalStore } from "react";

/**
 * The current time, re-read every `intervalMs`. The server snapshot is the
 * render-time tick, so clocks show a real time in the initial HTML instead * of a placeholder; hydration reuses that tick, then the client snapshot * takes over, so server and client never mismatch.
 */
export function useNow(intervalMs = 30_000): Date | null {
  const tick = useSyncExternalStore(
    (onChange) => {
      const id = window.setInterval(onChange, intervalMs);
      return () => window.clearInterval(id);
    },
    () => Math.floor(Date.now() / intervalMs),
    () => Math.floor(Date.now() / intervalMs),
  );
  return new Date(tick * intervalMs);
}
