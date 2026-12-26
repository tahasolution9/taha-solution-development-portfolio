# ReelCraft — Video Editing & Animation Studio (Concept Build)

> Concept build by Taha Solutions · Fictional brand, demo data.
> ReelCraft is a fictional studio created to demonstrate professional video
> editing, e-commerce product video, wedding video editing, animation /
> explainer videos and AI video creation. No real client work is shown.

## Live demo

`docs/demos/reelcraft-video/index.html` — a single self-contained HTML file
(inline CSS/JS, no external assets or CDN). Deep violet + amber/gold on dark
charcoal, inline SVG film/timeline artwork, animated canvas preview scenes.

## 32 working features

1. Project library search by name or keyword
2. Project library filter by type (wedding, product, explainer, ad, AI)
3. Add clips to the timeline by scene type
4. Remove clips from the timeline
5. Reorder timeline clips left and right
6. Trim each clip duration with sliders
7. Play/pause animated preview with moving playhead and seek
8. Aspect ratio switcher (16:9, 9:16, 1:1) resizing the preview
9. Caption editor with live on-video overlay
10. Caption style picker (bold, classic, neon, minimal)
11. Music track picker with now-playing indicator
12. Music volume control with animated equalizer
13. Colour grade presets with before/after compare slider
14. Transition picker applied between clips
15. Title/text overlay editor
16. Logo watermark toggle and position picker
17. Playback speed control (0.5×–2×)
18. Render queue with live progress simulation
19. Cancel a render job mid-progress
20. Export settings (resolution/format) with file-size estimate
21. Storyboard view toggle for the timeline
22. Add timestamped revision comments
23. Resolve / reopen revision comments
24. Client approval toggle with status
25. Package pricing calculator (length, revisions, captions, rush)
26. Delivery checklist with progress percentage
27. Brief form validation with inline errors
28. WhatsApp handoff with pre-filled brief message
29. Save and load project via localStorage
30. Undo timeline changes and reset project
31. Toast notifications for key actions
32. Thumbnail picker — capture frames and choose a poster

## Backend code (representative)

- `api/server.js` — Express-style REST API: project library search/filter,
  timeline save/load, timestamped revision comments, client approval,
  export size estimate, render queue endpoints, pricing calculator and
  brief intake with the same validation rules as the demo (plus WhatsApp
  handoff URL generation).
- `api/render-jobs.js` — render queue service: export validation,
  file-size estimation by resolution/format, progress simulation and
  job cancellation. In production this maps to a BullMQ/Redis queue with
  FFmpeg workers.
- `db/schema.sql` — production Postgres schema: clients, projects,
  ordered timeline clips, revision comments, render jobs, delivery
  checklist items and briefs.

### Run the API locally

```bash
npm install express
node api/server.js        # listens on PORT or 4310
curl localhost:4310/api/health
```

## Pricing model (demo)

Product Video $39 · Professional Edit $49 · Explainer Animation $99 ·
Wedding Film $149 · AI Video $59 base, +$25 per extra finished minute,
+$10 per revision round beyond two, captions +$15, thumbnail +$10,
rush 24-hour delivery +40%.

## Contact

Built by **Taha Solutions** — WhatsApp: https://wa.me/923241016136
