"""WSGI entry point for the LearnPro concept project."""
import os
from django.core.wsgi import get_wsgi_application

os.environ.setdefault("DJANGO_SETTINGS_MODULE", "learnpro.settings")
application = get_wsgi_application()
