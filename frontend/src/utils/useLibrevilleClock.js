import { useEffect, useState } from 'react';

const DATE_FORMATTER = new Intl.DateTimeFormat('fr-FR', {
  timeZone: 'Africa/Libreville',
  weekday: 'short',
  day: '2-digit',
  month: 'short',
  year: 'numeric',
});

const TIME_FORMATTER = new Intl.DateTimeFormat('fr-FR', {
  timeZone: 'Africa/Libreville',
  hour: '2-digit',
  minute: '2-digit',
  second: '2-digit',
  hour12: false,
});

export function useLibrevilleClock() {
  const [now, setNow] = useState(() => new Date());

  useEffect(() => {
    const timer = setInterval(() => setNow(new Date()), 1000);
    return () => clearInterval(timer);
  }, []);

  return {
    dateLabel: DATE_FORMATTER.format(now),
    timeLabel: TIME_FORMATTER.format(now),
  };
}
