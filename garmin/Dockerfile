# The Garmin server as it is published, with a small service of ours before it.
# `dev` is what compose.yaml runs with the source mounted; `app` is the image compose.prod.yaml runs.

FROM python:3.12-slim AS base
ENV PYTHONUNBUFFERED=1 PYTHONDONTWRITEBYTECODE=1 PIP_NO_CACHE_DIR=1 PIP_DISABLE_PIP_VERSION_CHECK=1 PIP_ROOT_USER_ACTION=ignore
# The library writes small files of its own into the home folder; nothing in there is needed for long.
ENV HOME=/tmp
WORKDIR /app
COPY requirements.txt ./
RUN pip install -r requirements.txt
EXPOSE 8000
CMD ["uvicorn", "lares_garmin.main:app", "--host", "0.0.0.0", "--port", "8000", "--no-access-log"]

FROM base AS dev
COPY requirements-dev.txt ./
RUN pip install -r requirements-dev.txt

FROM base AS app
COPY lares_garmin ./lares_garmin
USER nobody
