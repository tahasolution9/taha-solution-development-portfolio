"use strict";
/**
 * ReelCraft — render queue service (representative backend code).
 * Concept build by Taha Solutions. Fictional brand, demo data.
 *
 * In production this module would enqueue jobs to a worker fleet
 * (e.g. BullMQ/Redis + FFmpeg workers) and persist state in Postgres
 * (see ../db/schema.sql). Here it is a self-contained in-memory
 * simulation mirroring the demo's render queue behaviour.
 */

const RESOLUTION_MB_PER_SEC = { 720: 0.55, 1080: 1.15, 2160: 4.4 };
const FORMAT_FACTOR = { mp4: 1, mov: 6.5, webm: 0.72, gif: 1.9 };

/** Estimate exported file size in MB for a timeline. */
function estimateFileSizeMb({ durationSec, resolution = 1080, format = "mp4" }) {
  const perSec = (RESOLUTION_MB_PER_SEC[resolution] || 1.15) *
    (FORMAT_FACTOR[format] || 1);
  return Math.round(perSec * durationSec * 10) / 10;
}

/** Validate an export request before it enters the queue. */
function validateExport({ clips, resolution, format }) {
  const errors = [];
  if (!Array.isArray(clips) || clips.length === 0) {
    errors.push("timeline must contain at least one clip");
  }
  if (Array.isArray(clips)) {
    clips.forEach((clip, i) => {
      if (!clip.type) errors.push(`clip ${i + 1} is missing a scene type`);
      if (!(clip.durationSec >= 2 && clip.durationSec <= 15)) {
        errors.push(`clip ${i + 1} duration must be 2–15s`);
      }
    });
  }
  if (!RESOLUTION_MB_PER_SEC[resolution]) errors.push("unsupported resolution");
  if (!FORMAT_FACTOR[format]) errors.push("unsupported format");
  return errors;
}

class RenderQueue {
  constructor({ onProgress = () => {}, tickMs = 260 } = {}) {
    this.jobs = new Map();
    this.seq = 0;
    this.onProgress = onProgress;
    this.tickMs = tickMs;
  }

  /** Queue a render job; returns the job record. */
  enqueue({ projectId, projectName, clips, resolution = 1080, format = "mp4", grade = "warm" }) {
    const errors = validateExport({ clips, resolution, format });
    if (errors.length) {
      const err = new Error(errors.join("; "));
      err.status = 422;
      throw err;
    }
    const durationSec = clips.reduce((sum, c) => sum + c.durationSec, 0);
    const job = {
      id: ++this.seq,
      projectId,
      projectName,
      resolution,
      format,
      grade,
      durationSec,
      estimatedSizeMb: estimateFileSizeMb({ durationSec, resolution, format }),
      status: "rendering",
      progress: 0,
      createdAt: new Date().toISOString(),
      completedAt: null,
      timer: null,
    };
    this.jobs.set(job.id, job);

    // Simulated worker: replace with FFmpeg progress events in production.
    job.timer = setInterval(() => {
      job.progress = Math.min(100, job.progress + 4 + Math.random() * 9);
      if (job.progress >= 100) {
        job.progress = 100;
        job.status = "complete";
        job.completedAt = new Date().toISOString();
        clearInterval(job.timer);
      }
      this.onProgress(this.publicJob(job));
    }, this.tickMs);

    return this.publicJob(job);
  }

  /** Cancel a running job. Returns the updated job, or null if unknown. */
  cancel(id) {
    const job = this.jobs.get(Number(id));
    if (!job) return null;
    if (job.status === "rendering") {
      clearInterval(job.timer);
      job.status = "cancelled";
      job.completedAt = new Date().toISOString();
      this.onProgress(this.publicJob(job));
    }
    return this.publicJob(job);
  }

  get(id) {
    const job = this.jobs.get(Number(id));
    return job ? this.publicJob(job) : null;
  }

  list(projectId) {
    return [...this.jobs.values()]
      .filter((j) => projectId === undefined || j.projectId === projectId)
      .map((j) => this.publicJob(j));
  }

  publicJob(job) {
    const { timer, ...rest } = job;
    return { ...rest, progress: Math.floor(rest.progress) };
  }
}

module.exports = { RenderQueue, estimateFileSizeMb, validateExport };
