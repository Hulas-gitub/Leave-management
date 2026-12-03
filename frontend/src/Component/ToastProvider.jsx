import { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react';
import { AlertCircle, AlertTriangle, CheckCircle2, X } from 'lucide-react';

const ToastContext = createContext(null);
const ConfirmToastContext = createContext(null);

export function ToastProvider({ children }) {
  const [toast, setToast] = useState(null);
  const [confirmState, setConfirmState] = useState(null);
  const timeoutRef = useRef(null);
  const confirmResolverRef = useRef(null);

  const dismissToast = useCallback(() => {
    window.clearTimeout(timeoutRef.current);
    setToast(null);
  }, []);

  const showToast = useCallback((message, type = 'success', duration = 4000) => {
    window.clearTimeout(timeoutRef.current);
    setToast({ id: Date.now(), message, type });
    timeoutRef.current = window.setTimeout(() => setToast(null), duration);
  }, []);

  const resolveConfirm = useCallback((accepted) => {
    const resolver = confirmResolverRef.current;
    confirmResolverRef.current = null;
    setConfirmState(null);
    if (resolver) resolver(Boolean(accepted));
  }, []);

  const confirmToast = useCallback((options) => {
    const config = typeof options === 'string' ? { message: options } : (options || {});
    if (confirmResolverRef.current) {
      confirmResolverRef.current(false);
    }
    return new Promise((resolve) => {
      confirmResolverRef.current = resolve;
      setConfirmState({
        id: Date.now(),
        message: config.message || 'Êtes-vous sûr de vouloir effectuer cette opération ?',
        confirmLabel: config.confirmLabel || 'Confirmer',
        cancelLabel: config.cancelLabel || 'Annuler',
        tone: config.tone || 'danger',
      });
    });
  }, []);

  useEffect(() => () => {
    window.clearTimeout(timeoutRef.current);
    if (confirmResolverRef.current) {
      confirmResolverRef.current(false);
    }
  }, []);

  return (
    <ToastContext.Provider value={showToast}>
      <ConfirmToastContext.Provider value={confirmToast}>
        {children}

        {confirmState && (
          <div
            key={confirmState.id}
            className="app-toast app-toast-confirm"
            role="alertdialog"
            aria-modal="false"
            aria-live="assertive"
          >
            <span className="app-toast-icon" aria-hidden="true">
              <AlertTriangle size={17} />
            </span>
            <span className="app-toast-message">{confirmState.message}</span>
            <div className="app-toast-actions">
              <button
                type="button"
                className="app-toast-btn app-toast-btn-cancel"
                onClick={() => resolveConfirm(false)}
              >
                {confirmState.cancelLabel}
              </button>
              <button
                type="button"
                className={`app-toast-btn app-toast-btn-confirm ${confirmState.tone === 'warning' ? 'tone-warning' : ''}`}
                onClick={() => resolveConfirm(true)}
              >
                {confirmState.confirmLabel}
              </button>
            </div>
          </div>
        )}

        {toast && !confirmState && (
          <div
            key={toast.id}
            className={`app-toast app-toast-${toast.type}`}
            role={toast.type === 'error' ? 'alert' : 'status'}
            aria-live="polite"
          >
            <span className="app-toast-icon" aria-hidden="true">
              {toast.type === 'error' ? <AlertCircle size={17} /> : <CheckCircle2 size={17} />}
            </span>
            <span className="app-toast-message">{toast.message}</span>
            <button
              type="button"
              className="app-toast-close"
              onClick={dismissToast}
              aria-label="Fermer la notification"
            >
              <X size={14} />
            </button>
          </div>
        )}
      </ConfirmToastContext.Provider>
    </ToastContext.Provider>
  );
}

export function useToast() {
  const context = useContext(ToastContext);
  if (!context) throw new Error('useToast doit être utilisé dans ToastProvider.');
  return context;
}

export function useConfirmToast() {
  const context = useContext(ConfirmToastContext);
  if (!context) throw new Error('useConfirmToast doit être utilisé dans ToastProvider.');
  return context;
}
