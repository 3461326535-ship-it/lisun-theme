# UI convergence test-site deployment

## Package

- Source branch: `ui-convergence`
- Baseline: `master` `565e93a004260c51d68491046c39dd4072af03cc`
- Production file manifest: `reports/deployment-files.txt` (27 files)
- Package: `D:\20261126-lisuntheme-snapshots\20261126-1705\ui-convergence-deploy.tar`
- Package SHA-256: `8E78D3CFBDC1FB841765AA11451273EEE87B61CE68BB1C739FE8D142EFF7B0A8`

## Chinese test site

- Target: `demo.lisungroup.cn`
- Theme directory: `/www/wwwroot/demo.lisungroup.cn/wp-content/themes/lisun`
- Deployment method: SHA-256 verified tar package, extract only the 27 manifest files.
- Existing full pre-deployment snapshot remains at `D:\20261126-lisuntheme-snapshots\20261126-1705\chinese-current`.
- Post-deployment verification: all 27 remote file SHA-256 values match the branch working tree.
- Regression audit: in progress when this record was created.

## English test site

- Target: `demo1.lisungroup.com`
- Pre-deployment snapshot is complete at `D:\20261126-lisuntheme-snapshots\20261126-1705\english-current`.
- Deployment pending restoration of the authorized FTP session credentials; no English files were changed by the Chinese deployment.
