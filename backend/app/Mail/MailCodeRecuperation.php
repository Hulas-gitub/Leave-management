<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * MailCodeRecuperation
 *
 * Mailable LEAVE — Envoi du code de vérification 2FA à 8 chiffres (mot de passe oublié).
 * Template HTML intégré directement dans build() via $this->html().
 * Logo chargé depuis public/leav-logo.png en base64 (fallback SVG si absent).
 *
 * IMPORTANT : ShouldQueue intentionnellement retiré → envoi synchrone immédiat.
 */
class MailCodeRecuperation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string  $nom,
        public readonly string  $email,
        public readonly string  $code,
        public readonly int     $minutesValidite = 10,
        public readonly ?string $adresseIp = null,
    ) {}

    // =========================================================================
    // ENVELOPE — Sujet de l'email
    // =========================================================================

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🔐 [2FA] Code de récupération LEAVE — ' . $this->nom,
        );
    }

    // =========================================================================
    // BUILD
    // =========================================================================

    public function build(): static
    {
        return $this->html($this->renderHtml());
    }

    // =========================================================================
    // RENDU HTML
    // =========================================================================

    private function renderHtml(): string
    {
        $accent       = '#087a3b';
        $accentLight  = '#f0fdf4';
        $accentBorder = '#bbf7d0';
        $tagBg        = '#dcfce7';
        $tagText      = '#065f46';

        $appName   = config('app.name', 'LEAVE Management');
        $reactUrl  = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $annee     = date('Y');
        $dateHeure = now()->format('d/m/Y à H:i');

        $nomSafe   = e($this->nom);
        $emailSafe = e($this->email);
        $codeSafe  = e($this->code);
        $ipSafe    = e($this->adresseIp ?: 'Non renseignée');
        $loginUrl  = "{$reactUrl}/connexion";

        $logoB64  = $this->encodeLogoBase64();
        $logoMain = $logoB64
            ? "<img src=\"data:image/png;base64,{$logoB64}\" height=\"42\" alt=\"LEAVE\" style=\"display:block;border:0;max-width:140px;object-fit:contain;\">"
            : $this->svgLogo(36, 43, $accent);
        $logoFoot = $logoB64
            ? "<img src=\"data:image/png;base64,{$logoB64}\" height=\"24\" alt=\"LEAVE\" style=\"display:block;border:0;opacity:0.65;max-width:90px;object-fit:contain;\">"
            : $this->svgLogo(24, 29, '#999999');

        return <<<HTML
<!DOCTYPE html>
<html lang="fr" xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="x-apple-disable-message-reformatting">
  <title>{$appName} — Code de vérification 2FA</title>
  <style>
    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family: 'Segoe UI', Helvetica, Arial, sans-serif;
      background: #f1f5f9;
      -webkit-font-smoothing: antialiased;
      -webkit-text-size-adjust: 100%;
      width: 100%;
    }
    img { border:0; display:block; }
    a { text-decoration:none; color:inherit; }

    .ew { width:100%; padding:28px 16px; background:#f1f5f9; }
    .ec {
      width:100%; max-width:600px; margin:0 auto;
      background:#fff; border-radius:10px; overflow:hidden;
      box-shadow:0 2px 16px rgba(0,0,0,.08);
    }

    .s-hdr  { padding:20px 28px; border-bottom:1px solid #f0f0f0; }
    .s-hero { padding:26px 28px; }
    .s-body { padding:26px 28px; }
    .s-foot { padding:16px 28px 20px; background:#f9fafb; border-top:1px solid #f0f0f0; }

    .hdr-row  { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
    .hdr-logo { display:flex; align-items:center; gap:10px; }

    .otp-box {
      margin:20px 0 8px;
      padding:18px 24px;
      background:#fff;
      border:2px dashed {$accentBorder};
      border-radius:10px;
      text-align:center;
      box-shadow:0 2px 8px rgba(8,122,59,.06);
    }
    .otp-code {
      font-family: 'Courier New', Consolas, monospace;
      font-size:32px;
      font-weight:800;
      letter-spacing:8px;
      color:{$accent};
      line-height:1.2;
    }

    .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; }

    .cta {
      display:inline-block; background:#111; color:#fff !important;
      font-size:13px; font-weight:600; letter-spacing:.4px;
      padding:13px 28px; border-radius:6px; text-align:center;
    }

    .foot-row   { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
    .foot-right { margin-left:auto; text-align:right; }

    @media only screen and (max-width:480px) {
      .ew { padding:0 !important; }
      .ec { border-radius:0 !important; box-shadow:none !important; }
      .s-hdr, .s-hero, .s-body, .s-foot { padding:16px !important; }
      .hdr-row { flex-direction:column !important; align-items:flex-start !important; gap:12px !important; }
      .hero-title { font-size:16px !important; }
      .otp-code { font-size:24px !important; letter-spacing:5px !important; }
      .grid2 { grid-template-columns:1fr !important; }
      .cta { display:block !important; width:100% !important; padding:14px 16px !important; }
      .foot-row { flex-direction:column !important; align-items:flex-start !important; }
      .foot-right { margin-left:0 !important; text-align:left !important; }
    }
  </style>
</head>
<body>

<div class="ew">
<div class="ec">

  <!-- Barre colorée supérieure -->
  <div style="height:4px;background:{$accent};"></div>

  <!-- ═══ HEADER ═══ -->
  <div class="s-hdr" style="background:#fff;">
    <div class="hdr-row">
      <div class="hdr-logo">
        {$logoMain}
        <div>
          <div style="font-size:14px;font-weight:700;color:#111;line-height:1.2;">LEAVE Management</div>
          <div style="font-size:11px;color:#9ca3af;margin-top:2px;">Gestion des Congés · Back-Office RH</div>
        </div>
      </div>
      <div style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;background:{$tagBg};color:{$tagText};border:1px solid {$accentBorder};border-radius:20px;font-size:11px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;white-space:nowrap;">
        <span style="width:6px;height:6px;border-radius:50%;background:{$accent};flex-shrink:0;display:inline-block;"></span>
        2FA · CODE À 8 CHIFFRES
      </div>
    </div>
  </div>

  <!-- ═══ HERO ═══ -->
  <div class="s-hero" style="background:{$accentLight};border-bottom:1px solid {$accentBorder};">
    <div style="display:inline-block;background:{$tagBg};color:{$tagText};font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;padding:3px 10px;border-radius:4px;margin-bottom:12px;">
      RÉINITIALISATION DE MOT DE PASSE
    </div>
    <div class="hero-title" style="font-size:18px;font-weight:700;color:#111;margin-bottom:10px;line-height:1.35;">
      Votre code de vérification est prêt
    </div>
    <p style="font-size:14px;color:#4b5563;line-height:1.75;">
      Bonjour <strong style="color:#111;">{$nomSafe}</strong>,<br>
      Une demande de réinitialisation de mot de passe a été effectuée pour votre compte <strong style="color:#111;">{$emailSafe}</strong>. Saisissez le code à 8 chiffres ci-dessous dans les 8 cases de l'écran de vérification :
    </p>

    <div class="otp-box">
      <div style="font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#6b7280;margin-bottom:8px;">
        CODE DE SÉCURITÉ TEMPORAIRE
      </div>
      <div class="otp-code">{$codeSafe}</div>
      <div style="font-size:12px;color:#6b7280;margin-top:8px;">
        Valable pendant <strong style="color:{$accent};">{$this->minutesValidite} minutes</strong>
      </div>
    </div>
  </div>

  <!-- ═══ BODY ═══ -->
  <div class="s-body">

    <div style="font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#9ca3af;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #f0f0f0;">
      Informations de sécurité
    </div>
    <div style="background:#fff;border:1px solid #e5e7eb;border-left:3px solid {$accent};border-radius:6px;padding:16px 18px;margin-bottom:22px;">
      <div class="grid2">
        {$this->field('Compte concerné', $emailSafe)}
        {$this->field('Date et heure', $dateHeure)}
        {$this->field('Adresse IP', $ipSafe)}
        {$this->field('Expiration', "Dans {$this->minutesValidite} minutes")}
      </div>
    </div>

    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:12px 16px;margin-bottom:22px;font-size:12px;color:#854d0e;line-height:1.6;">
      <strong>Important :</strong> Ne partagez jamais ce code. Si vous n'êtes pas à l'origine de cette demande, ignorez ce message et prévenez immédiatement l'administrateur système.
    </div>

    <div style="text-align:center;margin-bottom:20px;">
      <a href="{$loginUrl}" class="cta">Retourner sur LEAVE &rarr;</a>
    </div>

    <p style="font-size:11px;color:#9ca3af;text-align:center;line-height:1.7;border-top:1px solid #f0f0f0;padding-top:16px;">
      Message généré automatiquement le {$dateHeure} par {$appName}.<br>
      Merci de ne pas répondre à cet email.
    </p>

  </div>

  <!-- ═══ FOOTER ═══ -->
  <div class="s-foot">
    <div class="foot-row">
      {$logoFoot}
      <div>
        <div style="font-size:11px;color:#9ca3af;">noreply@sgs-gabon.com &mdash; Message automatique</div>
      </div>
      <div class="foot-right">
        <div style="font-size:11px;color:#9ca3af;">&copy; {$annee} SGS Gabon — Tous droits réservés</div>
        <div style="font-size:11px;color:#9ca3af;margin-top:2px;">
          Destinataire&nbsp;: <span style="color:#6b7280;font-weight:500;">{$nomSafe}</span>
        </div>
      </div>
    </div>
  </div>

</div>
</div>

</body>
</html>
HTML;
    }

    // =========================================================================
    // UTILITAIRES PRIVÉS
    // =========================================================================

    private function field(string $label, string $value): string
    {
        return <<<HTML
<div>
  <div style="font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#9ca3af;margin-bottom:4px;">{$label}</div>
  <div style="font-size:13px;font-weight:600;color:#111111;">{$value}</div>
</div>
HTML;
    }

    private function encodeLogoBase64(): ?string
    {
        $path = public_path('leav-logo.png');
        // Évite d'alourdir l'email si le PNG dépasse 50 Ko (Gmail/Outlook tronquent les emails > 102 Ko)
        if (!file_exists($path) || filesize($path) > 51200) {
            return null;
        }
        try {
            return base64_encode(file_get_contents($path));
        } catch (\Throwable) {
            return null;
        }
    }

    private function svgLogo(int $w, int $h, string $iconColor = '#087a3b'): string
    {
        return <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 52 62" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;flex-shrink:0;">
  <path d="M26 2 L50 12 L50 34 C50 48 38 58 26 62 C14 58 2 48 2 34 L2 12 Z" fill="{$iconColor}"/>
  <path d="M26 6 L47 15 L47 34 C47 46.5 36.5 55.5 26 59 C15.5 55.5 5 46.5 5 34 L5 15 Z" fill="#ffffff"/>
  <path d="M22 30 L26 35 L34 25" stroke="{$iconColor}" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG;
    }
}
