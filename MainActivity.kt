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
        "http://192.168.1.245/louvortom/",
        "http://192.168.1.245/louvortom/index.php",
        "http://192.168.1.245/plenitude/",
        "http://192.168.1.245/"
    )
    private var urlIndex = 0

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
        settings.mediaPlaybackRequiresUserGesture = false
        settings.mixedContentMode = WebSettings.MIXED_CONTENT_ALWAYS_ALLOW

        webView.webViewClient = object : WebViewClient() {
            override fun onPageFinished(view: WebView?, url: String?) {
                progressBar.visibility = View.GONE
            }

            override fun onReceivedHttpError(
                view: WebView?,
                request: WebResourceRequest?,
                errorResponse: android.webkit.WebResourceResponse?
            ) {
                if (request?.isForMainFrame == true && errorResponse?.statusCode == 404) {
                    tryNextUrlOrShowError(view, "HTTP 404 Not Found")
                }
            }

            override fun onReceivedError(
                view: WebView?,
                request: WebResourceRequest?,
                error: WebResourceError?
            ) {
                if (request?.isForMainFrame == true) {
                    val msg = error?.description?.toString() ?: "Falha de conexão"
                    tryNextUrlOrShowError(view, msg)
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
        urlIndex++
        if (urlIndex < candidateUrls.size) {
            view?.loadUrl(candidateUrls[urlIndex])
            return
        }
        progressBar.visibility = View.GONE
        val tentados = candidateUrls.joinToString("<br>")
        val htmlErro = """
            <html><body style="background:#060606;color:#f3dfb9;font-family:sans-serif;padding:24px;text-align:center;">
                <h2>Não encontrado (teste)</h2>
                <p style="color:#a1a1aa;margin-top:10px;">Confirme o IPv4 do PC no MAMP e a mesma rede Wi-Fi.</p>
                <p style="color:#d4af7a;font-size:12px;margin-top:12px;word-break:break-all;">$tentados</p>
                <p style="color:#fca5a5;font-size:13px;margin-top:10px;">$msg</p>
            </body></html>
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

    override fun onBackPressed() {
        if (::webView.isInitialized && webView.canGoBack()) {
            webView.goBack()
        } else {
            super.onBackPressed()
        }
    }
}
