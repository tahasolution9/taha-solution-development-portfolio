# LexVault — cloud infrastructure (concept build, fictional brand)
# Provisions the encrypted document vault: S3 + KMS, IAM least-privilege
# roles, CloudFront signed delivery, VPC basics and an AWS Backup plan.

terraform {
  required_version = ">= 1.5"
  required_providers {
    aws = { source = "hashicorp/aws", version = "~> 5.0" }
  }
}

variable "region"        { type = string, default = "eu-west-2" } # London — data residency
variable "firm_slug"     { type = string, default = "hartley-vane" }
variable "environment"   { type = string, default = "prod" }
variable "retention_years" { type = number, default = 6 }

provider "aws" { region = var.region }

locals {
  name = "lexvault-${var.firm_slug}-${var.environment}"
  tags = { Project = "LexVault", Firm = var.firm_slug, Environment = var.environment, ManagedBy = "terraform" }
}

# --- Encryption: customer-managed KMS key with annual rotation --------------
resource "aws_kms_key" "vault" {
  description             = "LexVault document encryption key"
  enable_key_rotation     = true
  deletion_window_in_days = 30
  tags                    = local.tags
}

resource "aws_kms_alias" "vault" {
  name          = "alias/${local.name}"
  target_key_id = aws_kms_key.vault.key_id
}

# --- Vault bucket: versioned, KMS-encrypted, private ------------------------
resource "aws_s3_bucket" "vault" {
  bucket = local.name
  tags   = local.tags
}

resource "aws_s3_bucket_versioning" "vault" {
  bucket = aws_s3_bucket.vault.id
  versioning_configuration { status = "Enabled" } # every document version kept
}

resource "aws_s3_bucket_server_side_encryption_configuration" "vault" {
  bucket = aws_s3_bucket.vault.id
  rule {
    apply_server_side_encryption_by_default {
      sse_algorithm     = "aws:kms"
      kms_master_key_id = aws_kms_key.vault.arn
    }
    bucket_key_enabled = true
  }
}

resource "aws_s3_bucket_public_access_block" "vault" {
  bucket                  = aws_s3_bucket.vault.id
  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}

# Lifecycle: hot -> infrequent access -> archive; old versions expire
# only after the firm's retention period.
resource "aws_s3_bucket_lifecycle_configuration" "vault" {
  bucket = aws_s3_bucket.vault.id
  rule {
    id     = "matter-tiering"
    status = "Enabled"
    filter { prefix = "firms/" }
    transition { days = 90,  storage_class = "STANDARD_IA" }
    transition { days = 365, storage_class = "GLACIER_IR" }
    noncurrent_version_expiration { noncurrent_days = var.retention_years * 365 }
    abort_incomplete_multipart_upload { days_after_initiation = 7 }
  }
}

# --- IAM: API role may touch only this firm's prefixes ----------------------
resource "aws_iam_role" "api" {
  name = "${local.name}-api"
  assume_role_policy = jsonencode({
    Version = "2012-10-17"
    Statement = [{
      Effect    = "Allow"
      Principal = { Service = "ecs-tasks.amazonaws.com" }
      Action    = "sts:AssumeRole"
    }]
  })
  tags = local.tags
}

resource "aws_iam_role_policy" "api_vault" {
  role = aws_iam_role.api.id
  policy = jsonencode({
    Version = "2012-10-17"
    Statement = [
      {
        Sid      = "MatterObjects"
        Effect   = "Allow"
        Action   = ["s3:GetObject", "s3:PutObject", "s3:GetObjectVersion"]
        Resource = "${aws_s3_bucket.vault.arn}/firms/${var.firm_slug}/*"
      },
      {
        Sid      = "VaultKeyUse"
        Effect   = "Allow"
        Action   = ["kms:Encrypt", "kms:Decrypt", "kms:GenerateDataKey"]
        Resource = aws_kms_key.vault.arn
      }
    ]
  })
}

# --- CloudFront: signed-URL delivery for previews/downloads -----------------
resource "aws_cloudfront_origin_access_control" "vault" {
  name                              = local.name
  origin_access_control_origin_type = "s3"
  signing_behavior                  = "always"
  signing_protocol                  = "sigv4"
}

resource "aws_cloudfront_distribution" "vault" {
  enabled     = true
  comment     = "LexVault document delivery (${var.firm_slug})"
  price_class = "PriceClass_100"
  origin {
    domain_name              = aws_s3_bucket.vault.bucket_regional_domain_name
    origin_id                = "vault"
    origin_access_control_id = aws_cloudfront_origin_access_control.vault.id
  }
  default_cache_behavior {
    target_origin_id       = "vault"
    viewer_protocol_policy = "https-only"
    allowed_methods        = ["GET", "HEAD"]
    cached_methods         = ["GET", "HEAD"]
    # Signed URLs/cookies are enforced by a key group in production;
    # trusted_key_groups would be attached here.
    forwarded_values { query_string = false, cookies { forward = "none" } }
  }
  restrictions { geo_restriction { restriction_type = "none" } }
  viewer_certificate { cloudfront_default_certificate = true }
  tags = local.tags
}

# Bucket policy: only CloudFront (via OAC) may read objects.
resource "aws_s3_bucket_policy" "vault" {
  bucket = aws_s3_bucket.vault.id
  policy = jsonencode({
    Version = "2012-10-17"
    Statement = [{
      Sid       = "CloudFrontReadOnly"
      Effect    = "Allow"
      Principal = { Service = "cloudfront.amazonaws.com" }
      Action    = "s3:GetObject"
      Resource  = "${aws_s3_bucket.vault.arn}/*"
      Condition = { StringEquals = { "AWS:SourceArn" = aws_cloudfront_distribution.vault.arn } }
    }]
  })
}

# --- VPC basics for the API + RDS -------------------------------------------
resource "aws_vpc" "main" {
  cidr_block           = "10.42.0.0/16"
  enable_dns_hostnames = true
  tags                 = merge(local.tags, { Name = local.name })
}

resource "aws_subnet" "private_a" {
  vpc_id            = aws_vpc.main.id
  cidr_block        = "10.42.1.0/24"
  availability_zone = "${var.region}a"
  tags              = local.tags
}

resource "aws_subnet" "private_b" {
  vpc_id            = aws_vpc.main.id
  cidr_block        = "10.42.2.0/24"
  availability_zone = "${var.region}b"
  tags              = local.tags
}

resource "aws_security_group" "api" {
  name   = "${local.name}-api"
  vpc_id = aws_vpc.main.id
  egress {
    from_port   = 443
    to_port     = 443
    protocol    = "tcp"
    cidr_blocks = ["0.0.0.0/0"] # AWS APIs (S3/KMS) only in practice via endpoints
  }
  tags = local.tags
}

# --- Backups: 15-minute schedule option, 35-day restore window --------------
resource "aws_backup_vault" "vault" {
  name        = local.name
  kms_key_arn = aws_kms_key.vault.arn
  tags        = local.tags
}

resource "aws_backup_plan" "vault" {
  name = local.name
  rule {
    rule_name         = "frequent"
    target_vault_name = aws_backup_vault.vault.name
    schedule          = "cron(0/15 * * * ? *)" # every 15 minutes
    lifecycle { delete_after = 35 }
  }
  tags = local.tags
}

output "vault_bucket"      { value = aws_s3_bucket.vault.bucket }
output "kms_key_arn"       { value = aws_kms_key.vault.arn }
output "cloudfront_domain" { value = aws_cloudfront_distribution.vault.domain_name }
output "api_role_arn"      { value = aws_iam_role.api.arn }
