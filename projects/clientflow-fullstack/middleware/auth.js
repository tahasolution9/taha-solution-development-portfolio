"use strict";
/**
 * ClientFlow CRM — concept build (fictional brand, demo data only).
 * JWT authentication + role-based authorization middleware.
 */
const jwt = require("jsonwebtoken");

const ROLES = ["Admin", "Sales Rep", "Viewer"];

// Permission matrix mirrored by the demo's Roles & Permissions view.
// In production this would be loaded from the `role_permissions` table.
const PERMISSIONS = {
  Admin: ["view", "create", "edit", "delete", "export", "manage_team", "settings"],
  "Sales Rep": ["view", "create", "edit", "export"],
  Viewer: ["view"],
};

function signToken(user) {
  if (!process.env.JWT_SECRET) throw new Error("JWT_SECRET is not set");
  return jwt.sign(
    { sub: user.id, email: user.email, role: user.role, workspaceId: user.workspace_id },
    process.env.JWT_SECRET,
    { expiresIn: process.env.JWT_EXPIRES_IN || "8h" }
  );
}

/** Require a valid `Authorization: Bearer <token>` header. */
function requireAuth(req, res, next) {
  const header = req.get("authorization") || "";
  const token = header.startsWith("Bearer ") ? header.slice(7) : null;
  if (!token) return res.status(401).json({ error: "Missing bearer token" });
  try {
    const payload = jwt.verify(token, process.env.JWT_SECRET);
    req.user = {
      id: payload.sub,
      email: payload.email,
      role: payload.role,
      workspaceId: payload.workspaceId,
    };
    return next();
  } catch (err) {
    return res.status(401).json({ error: "Invalid or expired token" });
  }
}

/** Require one of the given roles, e.g. requireRole("Admin"). */
function requireRole(...roles) {
  return (req, res, next) => {
    if (!req.user) return res.status(401).json({ error: "Not authenticated" });
    if (!roles.includes(req.user.role)) {
      return res.status(403).json({ error: `Role '${req.user.role}' cannot perform this action` });
    }
    return next();
  };
}

/** Require a named permission from the matrix above. */
function requirePermission(permission) {
  return (req, res, next) => {
    if (!req.user) return res.status(401).json({ error: "Not authenticated" });
    const granted = PERMISSIONS[req.user.role] || [];
    if (!granted.includes(permission)) {
      return res.status(403).json({ error: `Missing permission: ${permission}` });
    }
    return next();
  };
}

module.exports = { ROLES, PERMISSIONS, signToken, requireAuth, requireRole, requirePermission };
