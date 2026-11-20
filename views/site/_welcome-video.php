<?php

use yii\helpers\Html;

$campaignVideoUrl = Yii::getAlias('@web/videos/sispsa-este-22026-empieza-con-fuerza.mp4');

$this->registerCss(<<<'CSS'
.sispsa-campaign-video {
    position: relative;
    display: grid;
    grid-template-columns: minmax(240px, 0.8fr) minmax(0, 1.2fr);
    gap: clamp(20px, 4vw, 48px);
    align-items: center;
    margin: 0 0 24px;
    padding: clamp(22px, 4vw, 42px);
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.55);
    border-radius: 24px;
    background:
        radial-gradient(circle at 8% 10%, rgba(80, 190, 255, 0.32), transparent 32%),
        linear-gradient(125deg, #102d54 0%, #174e82 48%, #087e9b 100%);
    box-shadow: 0 18px 42px rgba(13, 48, 82, 0.18);
    color: #ffffff;
}

.sispsa-campaign-video::before,
.sispsa-campaign-video::after {
    position: absolute;
    z-index: 0;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 50%;
    content: "";
    pointer-events: none;
}

.sispsa-campaign-video::before {
    top: -115px;
    right: 24%;
    width: 280px;
    height: 280px;
}

.sispsa-campaign-video::after {
    right: 18%;
    bottom: -180px;
    width: 360px;
    height: 360px;
}

.sispsa-campaign-copy,
.sispsa-campaign-media {
    position: relative;
    z-index: 1;
    min-width: 0;
}

.sispsa-campaign-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
    padding: 7px 12px;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.11);
    color: #d7f7ff;
    font-size: 0.78rem;
    font-weight: 800;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

.sispsa-campaign-eyebrow i {
    color: #ffd166;
}

.sispsa-campaign-title {
    max-width: 520px;
    margin: 0 0 12px;
    color: #ffffff;
    font-size: clamp(1.7rem, 3.2vw, 2.65rem);
    font-weight: 800;
    letter-spacing: -0.035em;
    line-height: 1.08;
}

.sispsa-campaign-title span {
    color: #7ee8f2;
}

.sispsa-campaign-description {
    max-width: 440px;
    margin: 0;
    color: rgba(255, 255, 255, 0.84);
    font-size: 1rem;
    line-height: 1.65;
}

.sispsa-campaign-caption {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-top: 22px;
    color: rgba(255, 255, 255, 0.76);
    font-size: 0.84rem;
    font-weight: 600;
}

.sispsa-campaign-caption i {
    color: #7ee8f2;
}

.sispsa-campaign-media {
    padding: 8px;
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 18px;
    background: rgba(8, 24, 48, 0.42);
    box-shadow: 0 18px 38px rgba(3, 21, 43, 0.3);
    backdrop-filter: blur(8px);
}

.sispsa-campaign-media video {
    display: block;
    width: 100%;
    max-height: 390px;
    aspect-ratio: 16 / 9;
    border-radius: 12px;
    background: #07182c;
    object-fit: contain;
}

@media (max-width: 767.98px) {
    .sispsa-campaign-video {
        grid-template-columns: 1fr;
        gap: 22px;
        border-radius: 18px;
    }

    .sispsa-campaign-media video {
        max-height: 300px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .sispsa-campaign-video *,
    .sispsa-campaign-video *::before,
    .sispsa-campaign-video *::after {
        scroll-behavior: auto !important;
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
CSS);
?>

<section class="sispsa-campaign-video" aria-labelledby="sispsa-campaign-video-title">
    <div class="sispsa-campaign-copy">
        <div class="sispsa-campaign-eyebrow">
            <i class="fas fa-star" aria-hidden="true"></i>
            Inspiración SISPSA · 2026
        </div>
        <h2 class="sispsa-campaign-title" id="sispsa-campaign-video-title">
            Este 2026 <span>termina con fuerza</span>
        </h2>
        <p class="sispsa-campaign-description">
            Una nueva etapa para avanzar con propósito, crecer en equipo y seguir cuidando lo que más importa.
        </p>
        <div class="sispsa-campaign-caption">
            <i class="fas fa-heart" aria-hidden="true"></i>
            Dale play y termina el año con energía.
        </div>
    </div>
    <div class="sispsa-campaign-media">
        <video controls preload="metadata" playsinline aria-label="Video SISPSA: Este 2026 termina con fuerza">
            <source src="<?= Html::encode($campaignVideoUrl) ?>" type="video/mp4">
            Tu navegador no puede reproducir este video.
            <a href="<?= Html::encode($campaignVideoUrl) ?>">Abrir el video</a>.
        </video>
    </div>
</section>