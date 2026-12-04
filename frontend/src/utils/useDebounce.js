import { useEffect, useState } from 'react';

/**
 * Hook personnalisé pour debounce une valeur
 * @param {any} value - La valeur à debouncer
 * @param {number} delay - Le délai en ms (défaut: 150ms)
 * @returns {any} - La valeur debouncée
 */
export function useDebounce(value, delay = 150) {
  const [debouncedValue, setDebouncedValue] = useState(value);

  useEffect(() => {
    const handler = setTimeout(() => {
      setDebouncedValue(value);
    }, delay);

    return () => {
      clearTimeout(handler);
    };
  }, [value, delay]);

  return debouncedValue;
}
