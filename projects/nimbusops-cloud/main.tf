# NimbusOps — representative Terraform for the infrastructure the
# NimbusOps console manages. Fictional concept build by Taha Solutions;
# values are illustrative and nothing here is applied anywhere.

terraform {
  required_version = ">= 1.6"
  required_providers {
    aws = { source = "hashicorp/aws", version = "~> 5.0" }
  }
  backend "s3" {
    bucket = "nimbus-terraform-state"
    key    = "production/terraform.tfstate"
    region = "us-east-1"
  }
}

provider "aws" { region = var.region }

variable "region"        { type = string, default = "us-east-1" }
variable "instance_type" { type = string, default = "c6i.xlarge" }
variable "min_capacity"  { type = number, default = 2 }
variable "max_capacity"  { type = number, default = 12 }
variable "cpu_target"    { type = number, default = 65 }

# ---------- network ----------
resource "aws_vpc" "main" {
  cidr_block           = "10.0.0.0/16"
  enable_dns_hostnames = true
  tags = { Name = "nimbusops-prod" }
}

resource "aws_subnet" "public" {
  count                   = 2
  vpc_id                  = aws_vpc.main.id
  cidr_block              = "10.0.${count.index}.0/24"
  availability_zone       = "${var.region}${element(["a", "b"], count.index)}"
  map_public_ip_on_launch = true
}

resource "aws_subnet" "private" {
  count             = 2
  vpc_id            = aws_vpc.main.id
  cidr_block        = "10.0.1${count.index}.0/24"
  availability_zone = "${var.region}${element(["a", "b"], count.index)}"
}

# ---------- firewall (mirrors the console's Firewall view) ----------
resource "aws_security_group" "web" {
  name   = "nimbusops-web"
  vpc_id = aws_vpc.main.id

  ingress { # HTTPS from internet
    from_port = 443, to_port = 443, protocol = "tcp", cidr_blocks = ["0.0.0.0/0"]
  }
  ingress { # HTTP redirect
    from_port = 80, to_port = 80, protocol = "tcp", cidr_blocks = ["0.0.0.0/0"]
  }
  ingress { # SSH — office only
    from_port = 22, to_port = 22, protocol = "tcp", cidr_blocks = ["203.0.113.10/32"]
  }
  egress {
    from_port = 0, to_port = 0, protocol = "-1", cidr_blocks = ["0.0.0.0/0"]
  }
}

# ---------- load balancer ----------
resource "aws_lb" "web" {
  name               = "nimbusops-web"
  load_balancer_type = "application"
  security_groups    = [aws_security_group.web.id]
  subnets            = aws_subnet.public[*].id
}

resource "aws_lb_target_group" "web" {
  name     = "web-tier"
  port     = 443
  protocol = "HTTPS"
  vpc_id   = aws_vpc.main.id

  health_check {
    path     = "/healthz"
    interval = 10
  }
  deregistration_delay = 60 # graceful draining from the console
}

resource "aws_lb_listener" "https" {
  load_balancer_arn = aws_lb.web.arn
  port              = 443
  protocol          = "HTTPS"
  ssl_policy        = "ELBSecurityPolicy-TLS13-1-2-2021-06"
  certificate_arn   = aws_acm_certificate.main.arn

  default_action {
    type             = "forward"
    target_group_arn = aws_lb_target_group.web.arn
  }
}

# ---------- auto-scaling web tier ----------
resource "aws_launch_template" "web" {
  name_prefix   = "nimbusops-web-"
  image_id      = "ami-0c55b159cbfafe1f0" # hardened app image (illustrative)
  instance_type = var.instance_type

  network_interfaces { security_groups = [aws_security_group.web.id] }
  metadata_options    { http_tokens = "required" } # IMDSv2 only
}

resource "aws_autoscaling_group" "web" {
  name                = "web-tier"
  min_size            = var.min_capacity
  max_size            = var.max_capacity
  desired_capacity    = 4
  vpc_zone_identifier = aws_subnet.private[*].id
  target_group_arns   = [aws_lb_target_group.web.arn]
  health_check_type   = "ELB"

  launch_template {
    id      = aws_launch_template.web.id
    version = "$Latest"
  }
}

resource "aws_autoscaling_policy" "cpu_target" {
  name                   = "hold-cpu-${var.cpu_target}"
  autoscaling_group_name = aws_autoscaling_group.web.name
  policy_type            = "TargetTrackingScaling"

  target_tracking_configuration {
    predefined_metric_specification {
      predefined_metric_type = "ASGAverageCPUUtilization"
    }
    target_value = var.cpu_target
  }
}

# ---------- database (orders-postgres) ----------
resource "aws_db_subnet_group" "main" {
  name       = "nimbusops-private"
  subnet_ids = aws_subnet.private[*].id
}

resource "aws_db_instance" "orders" {
  identifier              = "orders-postgres"
  engine                  = "postgres"
  engine_version          = "16"
  instance_class          = "db.r6g.xlarge"
  allocated_storage       = 200
  storage_encrypted       = true
  multi_az                = true
  db_subnet_group_name    = aws_db_subnet_group.main.name
  backup_retention_period = 14 # matches the console backup schedule
  backup_window           = "03:00-04:00"
  deletion_protection     = true
  skip_final_snapshot     = false
}

# ---------- storage buckets ----------
resource "aws_s3_bucket" "assets"  { bucket = "nimbus-app-assets" }
resource "aws_s3_bucket" "uploads" { bucket = "nimbus-user-uploads" }
resource "aws_s3_bucket" "backups" { bucket = "nimbus-backups-cold" }

resource "aws_s3_bucket_public_access_block" "uploads" {
  bucket                  = aws_s3_bucket.uploads.id
  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}

resource "aws_s3_bucket_lifecycle_configuration" "backups" {
  bucket = aws_s3_bucket.backups.id
  rule {
    id     = "to-glacier"
    status = "Enabled"
    transition { days = 30, storage_class = "GLACIER" }
    expiration { days = 365 }
  }
}

# ---------- DNS & SSL ----------
resource "aws_acm_certificate" "main" {
  domain_name               = "nimbusops.io"
  subject_alternative_names = ["api.nimbusops.io", "app.nimbusops.io"]
  validation_method         = "DNS"
  lifecycle { create_before_destroy = true }
}

resource "aws_route53_record" "api" {
  zone_id = "Z0000000000EXAMPLE"
  name    = "api"
  type    = "CNAME"
  ttl     = 60
  records = [aws_lb.web.dns_name]
}

# ---------- alerting ----------
resource "aws_cloudwatch_metric_alarm" "cpu_high" {
  alarm_name          = "worker-cpu-above-90"
  metric_name         = "CPUUtilization"
  namespace           = "AWS/EC2"
  statistic           = "Average"
  period              = 600
  evaluation_periods  = 1
  threshold           = 90
  comparison_operator = "GreaterThanThreshold"
  alarm_actions       = ["arn:aws:sns:us-east-1:000000000000:ops-alerts"]
}

output "load_balancer_dns" { value = aws_lb.web.dns_name }
output "database_endpoint" { value = aws_db_instance.orders.endpoint }
