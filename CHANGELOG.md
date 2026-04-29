# Changelog

All notable changes to `edge-tts` will be documented in this file.

## [1.1.0] - 2026-04-29

### Added
- 新增 `TextProcessor` 类，实现文本预处理功能
  - 特殊字符移除（不支持的控制字符）
  - 智能文本分割（按字节长度、自然语言边界）
  - UTF-8 字符边界保护
  - XML 实体边界保护

- 新增详细异常类型
  - `NoAudioReceivedException`：未收到音频数据
  - `UnexpectedResponseException`：意外响应格式
  - `UnknownResponseException`：未知响应类型
  - `WebSocketErrorException`：WebSocket 错误
  - `SkewAdjustmentException`：时钟偏差调整错误

- 新增元数据解析功能
  - 支持 `WordBoundary` 和 `SentenceBoundary` 元数据
  - 自动计算音频偏移补偿
  - 支持字幕生成的基础数据

### Improved
- 完善 `DRM` 类
  - 添加时钟偏差校正机制
  - 添加 MUID 生成和 Cookie 管理
  - 添加 `handleClientResponseError` 方法处理 403 错误
  - 添加 `resetClockSkew` 和 `getClockSkew` 辅助方法

- 重写 `Communicator` 类
  - 更新 WebSocket URL 参数格式（与 Python 库一致）
  - 更新 User-Agent 到最新版本（Chrome 143）
  - 集成文本预处理功能
  - 集成元数据解析功能
  - 添加完整的消息处理逻辑
  - 添加 403 错误自动重试机制
  - 改进错误处理和异常抛出

- 更新 `SynthesisOptions` DTO
  - 添加 `boundary` 参数支持
  - 更新默认音频格式为 `audio-24khz-48kbitrate-mono-mp3`

### Fixed
- 修复 DRM 令牌生成逻辑，确保与微软服务兼容
- 修复文本处理问题，支持长文本和特殊字符
- 改进错误处理，提供更详细的异常信息

## [1.0.0] - 2026-04-29

### Added
- 初始发布
- 基础功能实现
- 完整的测试套件
