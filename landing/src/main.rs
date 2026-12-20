use askama::Template;
use axum::{
    Json, Router,
    body::Bytes,
    extract::{Path, State},
    http::{HeaderMap, StatusCode, header},
    response::{Html, IntoResponse, Response},
    routing::{get, post},
};
use serde::Deserialize;
use std::{env, time::Duration};

#[derive(Clone)]
struct AppState {
    api_url: String,
    preview_token: Option<String>,
    client: reqwest::Client,
}

#[derive(Deserialize, Template)]
#[template(path = "landing.html")]
struct Landing {
    #[serde(skip)]
    analytics_slug: String,
    #[serde(default)]
    testimonial_assets: String,
    brand: String,
    logo: String,
    #[serde(default)]
    logo_wordmark: bool,
    #[serde(default)]
    notice: String,
    title: String,
    subtitle: String,
    color: String,
    hero_image: String,
    gallery: Vec<String>,
    #[serde(default)]
    catalog: Vec<CatalogProduct>,
    material: String,
    dimensions: String,
    variants: String,
    shipping: String,
    price: String,
    promo_price: String,
    cta_label: String,
    whatsapp_url: String,
    #[serde(default)]
    whatsapp_number: String,
    #[serde(default)]
    address: String,
    #[serde(default)]
    map_url: String,
    seo_title: String,
    seo_description: String,
    share_image: String,
    indexable: bool,
    blocks: Vec<Block>,
}

#[derive(Deserialize)]
struct CatalogProduct {
    name: String,
    description: String,
    image: String,
    price: String,
    whatsapp_url: String,
}

#[derive(Deserialize)]
struct Block {
    #[serde(rename = "type")]
    kind: String,
    heading: Option<String>,
    body: Option<String>,
}

impl Block {
    fn example_portrait(&self) -> &'static str {
        match self.heading.as_deref() {
            Some("Marta Wonda · Contoh fiktif") => "marta",
            Some("Eli Weya · Contoh fiktif") => "eli",
            Some("Yuliana Yoku · Contoh fiktif") => "yuliana",
            _ => "",
        }
    }
}

impl Landing {
    fn anchor(&self, kind: &str) -> usize {
        self.blocks.iter().position(|block| block.kind == kind).map_or(0, |index| index + 1)
    }

    fn styles(&self) -> &'static str {
        include_str!("../static/landing.css")
    }

    fn testimonial_group(&self, &start: &usize) -> Option<&[Block]> {
        if start > 0 && self.blocks.get(start - 1)?.kind == "testimonial" {
            return None;
        }
        let count = self.blocks.get(start..)?.iter().take_while(|block| block.kind == "testimonial").count();
        let group = self.blocks.get(start..start + count)?;
        group.iter().any(|block| block.body.as_deref().is_some_and(|body| !body.trim().is_empty()))
            .then_some(group)
    }
}
#[tokio::main]
async fn main() -> Result<(), Box<dyn std::error::Error>> {
    let state = AppState {
        api_url: env::var("LANDING_API_URL").unwrap_or_else(|_| "http://127.0.0.1:8000".into()),
        preview_token: env::var("LANDING_PREVIEW_TOKEN").ok().filter(|value| !value.is_empty()),
        client: reqwest::Client::builder()
            .timeout(Duration::from_secs(4))
            .redirect(reqwest::redirect::Policy::none())
            .build()?,
    };
    let app = Router::new()
        .route("/health", get(|| async { "OK" }))
        .route("/landing.css", get(|| async {
            ([(header::CONTENT_TYPE, "text/css; charset=utf-8")], include_str!("../static/landing.css"))
        }))
        .route("/lp/{slug}", get(published))
        .route("/landing-analytics.js", get(|| async {
            ([(header::CONTENT_TYPE, "text/javascript; charset=utf-8")], include_str!("../static/analytics.js"))
        }))
        .route("/testimonials.js", get(|| async {
            ([(header::CONTENT_TYPE, "text/javascript; charset=utf-8")], include_str!("../static/testimonials.js"))
        }))
        .route("/testimonial-portraits.png", get(|| async {
            ([(header::CONTENT_TYPE, "image/png"), (header::CACHE_CONTROL, "public, max-age=86400")],
             &include_bytes!("../static/testimonial-portraits.png")[..])
        }))
        .route("/events", post(track))
        .route("/private/preview", post(preview))
        .fallback(|| async { error_page(StatusCode::NOT_FOUND, "Halaman tidak ditemukan") })
        .with_state(state);

    let host = env::var("LANDING_BIND").unwrap_or_else(|_| "127.0.0.1:3000".into());
    let listener = tokio::net::TcpListener::bind(&host).await?;
    println!("Landing page berjalan di http://{host}");
    axum::serve(listener, app).await?;

    Ok(())
}

async fn published(State(state): State<AppState>, Path(slug): Path<String>) -> Response {
    if slug.len() > 140 || slug.split('-').any(|part| {
        part.is_empty() || !part.bytes().all(|value| value.is_ascii_lowercase() || value.is_ascii_digit())
    }) {
        return error_page(StatusCode::NOT_FOUND, "Halaman tidak ditemukan");
    }

    let endpoint = format!("{}/api/v1/landing/{slug}", state.api_url.trim_end_matches('/'));
    match state.client.get(endpoint).send().await {
        Ok(response) if response.status() == StatusCode::NOT_FOUND => {
            error_page(StatusCode::NOT_FOUND, "Halaman tidak ditemukan")
        }
        Ok(response) if response.status().is_success() => match response.json::<Landing>().await {
            Ok(mut landing) => {
                landing.analytics_slug = slug;
                render(landing)
            }
            Err(_) => unavailable(),
        },
        _ => unavailable(),
    }
}

async fn track(State(state): State<AppState>, headers: HeaderMap, body: Bytes) -> StatusCode {
    if body.len() > 2048 || headers.get("sec-fetch-site").is_some_and(|value| value == "cross-site") {
        return StatusCode::BAD_REQUEST;
    }
    let Some(token) = state.preview_token else {
        return StatusCode::SERVICE_UNAVAILABLE;
    };
    let endpoint = format!("{}/api/v1/landing-events", state.api_url.trim_end_matches('/'));
    match state.client.post(endpoint)
        .bearer_auth(token)
        .header(header::CONTENT_TYPE, "application/json")
        .body(body)
        .send()
        .await
    {
        Ok(response) if response.status().is_success() => StatusCode::NO_CONTENT,
        Ok(response) if response.status().is_client_error() => response.status(),
        _ => StatusCode::SERVICE_UNAVAILABLE,
    }
}

async fn preview(
    State(state): State<AppState>,
    headers: HeaderMap,
    Json(mut landing): Json<Landing>,
) -> Response {
    let supplied = headers.get(header::AUTHORIZATION).and_then(|value| value.to_str().ok());
    let allowed = state.preview_token.as_ref().is_some_and(|token| {
        supplied == Some(format!("Bearer {token}").as_str())
    });
    if !allowed {
        return error_page(StatusCode::NOT_FOUND, "Halaman tidak ditemukan");
    }

    landing.indexable = false;
    render(landing)
}

fn render(landing: Landing) -> Response {
    match landing.render() {
        Ok(html) => ([(header::CACHE_CONTROL, "no-store")], Html(html)).into_response(),
        Err(_) => unavailable(),
    }
}

fn unavailable() -> Response {
    error_page(StatusCode::SERVICE_UNAVAILABLE, "Halaman sementara tidak tersedia")
}

fn error_page(status: StatusCode, title: &'static str) -> Response {
    (
        status,
        [(header::CACHE_CONTROL, "no-store")],
        Html(format!(
            "<!doctype html><html lang=\"id\"><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"><title>{title}</title><main><h1>{title}</h1></main></html>"
        )),
    )
        .into_response()
}
