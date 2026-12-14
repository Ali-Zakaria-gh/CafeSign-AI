<?php
/**
 * CafeSign - Sign Language Vocabulary & AI Readiness View (ADM-04, ADM-05)
 */
?>
<div style="margin-bottom: var(--space-md);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 4px;">
                🤟 Sign Language (ASL) Vocabulary (ADM-04)
            </h1>
            <p style="font-size: 0.9rem; color: var(--color-text-muted);">
                In-browser sign language recognition vocabulary — zero user video uploaded or stored
            </p>
        </div>

        <div>
            <span class="badge" style="background: #fef3c7; color: #92400e; border: 1.5px solid #f59e0b; padding: 6px 14px; font-size: 0.88rem; font-weight: 800;">
                Active Model: TF.js v1.2 (In-Browser)
            </span>
        </div>
    </div>
</div>

<!-- Architecture Integration Banner (Section 5 Hook) -->
<div class="card" style="background: linear-gradient(135deg, #fffbeb, #fef3c7); border: 2px dashed #d97706; margin-bottom: var(--space-lg);">
    <div class="card-body">
        <div style="display: flex; align-items: flex-start; gap: 14px;">
            <span style="font-size: 2.2rem;">🤖</span>
            <div>
                <h3 style="font-size: 1.1rem; font-weight: 800; color: #92400e; margin-bottom: 4px;">
                    In-Browser American Sign Language (ASL) Recognition
                </h3>
                <p style="font-size: 0.88rem; color: #78350f; line-height: 1.5; margin: 0;">
                    Camera processing and landmark recognition run strictly inside the browser via MediaPipe Hands and TensorFlow.js. Video is never uploaded or stored, and touch ordering is always available as a fallback.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Vocabulary Words Grid -->
<div class="card" style="background: #ffffff;">
    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: start; font-size: 0.92rem;">
                <thead>
                    <tr style="background: var(--color-surface-subtle); border-bottom: 2px solid var(--color-border); color: var(--color-text-main);">
                        <th style="padding: 12px 16px;">#</th>
                        <th style="padding: 12px 16px;">ASL Sign (English)</th>
                        <th style="padding: 12px 16px;">Semantic Type</th>
                        <th style="padding: 12px 16px; text-align: center;">Training Source</th>
                        <th style="padding: 12px 16px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($words as $w): ?>
                        <tr style="border-bottom: 1px solid var(--color-border-subtle);">
                            <td style="padding: 12px 16px; font-weight: 700; color: var(--color-text-muted);"><?= (int)$w['id'] ?></td>
                            <td style="padding: 12px 16px; font-family: sans-serif; font-weight: 700; color: var(--color-text-main);">
                                🤟 <?= e($w['label_en']) ?>
                            </td>
                            <td style="padding: 12px 16px;">
                                <span class="badge" style="background: var(--color-surface-subtle); color: var(--color-text-main); border: 1px solid var(--color-border);">
                                    <?= e($w['word_type'] ?? 'item') ?>
                                </span>
                            </td>
                            <td style="padding: 12px 16px; text-align: center; font-weight: 700; color: var(--color-primary);">
                                ASL Citizen
                            </td>
                            <td style="padding: 12px 16px; text-align: center;">
                                <span class="badge badge-available">
                                    ✓ Active
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
