{{/*
Expand the name of the chart.
*/}}
{{- define "meteoprint.name" -}}
{{- default .Chart.Name .Values.nameOverride | trunc 63 | trimSuffix "-" }}
{{- end }}

{{/*
Create a fully qualified app name.
*/}}
{{- define "meteoprint.fullname" -}}
{{- if .Values.fullnameOverride }}
{{- .Values.fullnameOverride | trunc 63 | trimSuffix "-" }}
{{- else }}
{{- $name := default .Chart.Name .Values.nameOverride }}
{{- if contains $name .Release.Name }}
{{- .Release.Name | trunc 63 | trimSuffix "-" }}
{{- else }}
{{- printf "%s-%s" .Release.Name $name | trunc 63 | trimSuffix "-" }}
{{- end }}
{{- end }}
{{- end }}

{{/*
Chart name and version label value.
*/}}
{{- define "meteoprint.chart" -}}
{{- printf "%s-%s" .Chart.Name .Chart.Version | replace "+" "_" | trunc 63 | trimSuffix "-" }}
{{- end }}

{{/*
Common labels.
*/}}
{{- define "meteoprint.labels" -}}
helm.sh/chart: {{ include "meteoprint.chart" . }}
{{ include "meteoprint.selectorLabels" . }}
app.kubernetes.io/version: {{ .Values.image.tag | default .Chart.AppVersion | quote }}
app.kubernetes.io/managed-by: {{ .Release.Service }}
{{- end }}

{{/*
Selector labels.
*/}}
{{- define "meteoprint.selectorLabels" -}}
app.kubernetes.io/name: {{ include "meteoprint.name" . }}
app.kubernetes.io/instance: {{ .Release.Name }}
{{- end }}

{{/*
Web component selector labels.
*/}}
{{- define "meteoprint.web.selectorLabels" -}}
{{ include "meteoprint.selectorLabels" . }}
app.kubernetes.io/component: web
{{- end }}

{{/*
Name of the CNPG Cluster. Its read-write Service is <name>-rw and the credentials
CNPG generates for the application owner are in the Secret <name>-app.
*/}}
{{- define "meteoprint.database.clusterName" -}}
{{ include "meteoprint.fullname" . }}-db
{{- end }}

{{/*
PostgreSQL image, shared by the server and the forecast purge (psql).
*/}}
{{- define "meteoprint.database.image" -}}
{{ printf "%s:%v" .Values.database.image.repository .Values.database.postgresMajor }}
{{- end }}

{{/*
DATABASE_URL, built from the Secret CNPG generates. Kubernetes expands $(VAR) only
from variables declared EARLIER in the same env list, so the order is load-bearing.
`uri` is already URL-escaped by CNPG and carries no query string, so Doctrine's
parameters are appended here.
*/}}
{{- define "meteoprint.database.env" -}}
- name: CNPG_APP_URI
  valueFrom:
    secretKeyRef:
      name: {{ include "meteoprint.database.clusterName" . }}-app
      key: uri
- name: DATABASE_URL
  value: "$(CNPG_APP_URI)?serverVersion={{ .Values.database.postgresMajor }}&charset=utf8"
{{- end }}
