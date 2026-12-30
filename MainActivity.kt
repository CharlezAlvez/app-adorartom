package com.plenitude.louvor

import android.Manifest
import android.annotation.SuppressLint
import android.content.pm.PackageManager
import android.os.Bundle
import android.view.View
import android.webkit.PermissionRequest
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebResourceResponse
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.ProgressBar
import androidx.appcompat.app.AppCompatActivity
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat

class MainActivity : AppCompatActivity() {

    private lateinit var webView: WebView
    private lateinit var progressBar: ProgressBar

    private val candidateUrls = listOf(
        "http://192.168.1.245/",
        "http://192.168.1.245/index.php"
    )
    private var urlIndex = 0
    private var errorShown = false

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        pedirPermissaoMicrofone()

        webView = findViewById(R.id.webview)
        progressBar = findViewById(R.id.progress_bar)
        webView.setBackgroundColor(0xFF060606.toInt())

        val settings = webView.settings
        settings.javaScriptEnabled = true
        settings.domStorageEnabled = true
        settings.databaseEnabled = true
        settings.allowFileAccess = true
        settings.allowContentAccess = true
        settings.mediaPlaybackRequiresUserGesture = false
        settings.mixedContentMode = WebSettings.MIXED_CONTENT_ALWAYS_ALLOW

        webView.webViewClient = object : WebViewClient() {
            override fun onPageFinished(view: WebView?, url: String?) {
                progressBar.visibility = View.GONE
            }

            override fun onReceivedHttpError(
                view: WebView?,
                request: WebResourceRequest?,
                errorResponse: WebResourceResponse?
            ) {
                if (request?.isForMainFrame == true && errorResponse?.statusCode == 404) {
                    tryNextUrlOrShowError(view, "HTTP 404 Not Found em ${request.url}")
                }
            }

            override fun onReceivedError(
                view: WebView?,
                request: WebResourceRequest?,
                error: WebResourceError?
            ) {
                if (request?.isForMainFrame == true) {
                    val msg = error?.description?.toString() ?: "Falha de conexão"
                    tryNextUrlOrShowError(view, "$msg (${request.url})")
                }
            }
        }

        webView.webChromeClient = object : WebChromeClient() {
            override fun onPermissionRequest(request: PermissionRequest) {
                runOnUiThread { request.grant(request.resources) }
            }
        }

        webView.loadUrl(candidateUrls[urlIndex])
    }

    private fun tryNextUrlOrShowError(view: WebView?, msg: String) {
        if (errorShown) return

        urlIndex++
        if (urlIndex < candidateUrls.size) {
            progressBar.visibility = View.VISIBLE
            view?.loadUrl(candidateUrls[urlIndex])
            return
        }

        errorShown = true
        progressBar.visibility = View.GONE
        val tentados = candidateUrls.joinToString("<br>")
        val htmlErro = """
            <html>
            <body style="background:#060606;color:#f3dfb9;font-family:sans-serif;padding:24px;text-align:center;">
                <h2>Não foi possível abrir o Plenitude Louvor</h2>
                <p style="color:#a1a1aa;margin-top:10px;">
                    Confirme o IPv4 atual do PC no MAMP (Apache em AdorarTom) e a mesma rede Wi-Fi.
                </p>
                <p style="color:#d4af7a;font-size:12px;margin-top:12px;word-break:break-all;">
                    $tentados
                </p>
                <p style="color:#fca5a5;font-size:13px;margin-top:10px;word-break:break-all;">
                    $msg
                </p>
            </body>
            </html>
        """.trimIndent()
        view?.loadDataWithBaseURL(null, htmlErro, "text/html", "UTF-8", null)
    }

    private fun pedirPermissaoMicrofone() {
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.RECORD_AUDIO)
            != PackageManager.PERMISSION_GRANTED
        ) {
            ActivityCompat.requestPermissions(this, arrayOf(Manifest.permission.RECORD_AUDIO), 101)
        }
    }

    @Deprecated("Deprecated in Java")
    override fun onBackPressed() {
        if (::webView.isInitialized && webView.canGoBack()) {
            webView.goBack()
        } else {
            @Suppress("DEPRECATION")
            super.onBackPressed()
        }
    }
}
