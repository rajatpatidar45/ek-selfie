import type { URLType } from '../HOC/withPreview'
interface FileName {
  name?: string | null
}
interface CallBack {
    start: () => void
    finish: () => void,
    exception: (Error) => void,
}
type ImageDownloadType = FileName & URLType & CallBack
export const imageDownload = ({ url, start, finish, name, exception }: ImageDownloadType) => {
  setTimeout(async () => {
    start && start()
    if (url) {
      try {
          const response = await fetch(url)
          const blobImage = await response.blob()

          const href = URL.createObjectURL(blobImage)
          const anchorElement = document.createElement('a')
          anchorElement.href = href
          anchorElement.download = `${name ?? 'preview'}-${(new Date()).getTime()}`

          document.body.appendChild(anchorElement)
          anchorElement.click()

          document.body.removeChild(anchorElement)
          window.URL.revokeObjectURL(href)
      }catch (e) {
          exception(e)
      }
        finish && finish()
    }

  }, 1000)
}
