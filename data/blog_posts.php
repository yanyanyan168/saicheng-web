<?php
// Auto-generated data file. Edit via admin panel, not manually.
return array (
  0 => 
  array (
    'id' => 1,
    'title' => '气体检测仪日常维护要注意什么？',
    'slug' => 'gas-detector-maintenance',
    'category' => '技术说明',
    'summary' => '从传感器保护、校准、充电和存放几个方面，说明气体检测类产品日常维护要点。',
    'content' => '气体检测仪属于长期工作的安全类设备，日常维护会直接影响检测稳定性。

## 1. 保持传感器进气口清洁
不要让油污、粉尘、胶水、酒精等物质长期堵塞传感器进气口。设备不用时，应放在干燥、清洁的位置。

## 2. 定期做校准和功能检查
如果设备用于现场检测，建议按照使用频率定期做零点检查、标准气体校准或功能测试。校准周期应以客户现场管理要求为准。

## 3. 注意电池和充电状态
长期不用时不要让电池完全亏电，重新启用前先充电并观察设备启动、自检和报警功能是否正常。

## 4. 异常时不要继续强行使用
如果出现读数漂移大、报警异常、显示错误或无法稳定开机，应及时联系技术人员处理。',
    'title_en' => 'Daily Maintenance Tips for Gas Detection Devices',
    'summary_en' => 'Maintenance points for sensor protection, calibration, charging, and storage.',
    'content_en' => 'Gas detection devices are safety-related products. Proper daily maintenance helps improve stability and reliability.

## 1. Keep the sensor inlet clean
Avoid oil, dust, glue, alcohol, or other contaminants blocking the sensor inlet for long periods. Store the device in a dry and clean place when not in use.

## 2. Perform calibration and function checks regularly
For field use, zero checks, standard gas calibration, or functional tests should be performed according to the usage frequency and site requirements.

## 3. Pay attention to battery and charging status
Do not leave the battery deeply discharged for long periods. Before reuse, charge the device and check startup, self-test, and alarm functions.

## 4. Stop using the device when abnormalities occur
If readings drift heavily, alarms behave abnormally, or the device cannot start reliably, contact technical support for inspection.',
    'cover_url' => '',
    'published_at' => '2026-05-25',
    'sort_order' => 30,
    'is_enabled' => 1,
    'created_at' => '2026-05-25 15:54:13',
    'updated_at' => '2026-05-25 15:54:13',
  ),
  1 => 
  array (
    'id' => 2,
    'title' => '电池充电器选择时应关注哪些参数？',
    'slug' => 'charger-selection-parameters',
    'category' => '产品应用',
    'summary' => '介绍电压、电流、充电阶段、保护功能和通信接口等充电器选型重点。',
    'content' => '选择电池充电器时，不建议只看功率大小，还要结合电池类型、串数、容量和使用场景综合判断。

## 1. 电压平台要匹配
充电器输出电压必须和电池包平台匹配，例如铅酸、锂电、磷酸铁锂等不同体系的满充电压并不相同。

## 2. 电流大小要结合容量
充电电流过小会导致充电时间长，过大则可能影响电池寿命或触发保护。实际项目中应按电芯规格和客户需求确定。

## 3. 保护功能很重要
常见保护包括过压、过流、短路、过温、反接、通信超时等。可靠的保护逻辑比单纯追求高电流更重要。

## 4. 是否需要通信
部分电池包需要通过 UART、CAN 或单线通信与充电器交互，充电器软件需要按协议执行启动、限流、停充和故障处理。',
    'title_en' => 'Key Parameters When Selecting a Battery Charger',
    'summary_en' => 'Voltage, current, charging stages, protection features, and communication interfaces for charger selection.',
    'content_en' => 'When selecting a battery charger, do not only look at power. Battery type, cell count, capacity, and application scenario should all be considered.

## 1. Match the voltage platform
The charger output voltage must match the battery pack platform. Lead-acid, lithium-ion, and LiFePO4 systems have different full-charge voltages.

## 2. Match current with capacity
Too little current increases charging time, while too much current may affect battery life or trigger protection. The actual value should follow cell specifications and customer requirements.

## 3. Protection features matter
Common protections include over-voltage, over-current, short circuit, over-temperature, reverse polarity, and communication timeout. Reliable protection logic is more important than simply increasing current.

## 4. Check whether communication is required
Some battery packs need UART, CAN, or single-wire communication with the charger. The charger firmware must follow the protocol for startup, current limiting, stop charging, and fault handling.',
    'cover_url' => '',
    'published_at' => '2026-05-25',
    'sort_order' => 20,
    'is_enabled' => 1,
    'created_at' => '2026-05-25 15:54:13',
    'updated_at' => '2026-05-25 15:54:13',
  ),
  2 => 
  array (
    'id' => 3,
    'title' => 'PCBA 定制开发一般需要准备哪些资料？',
    'slug' => 'pcba-custom-development-materials',
    'category' => '常见问题',
    'summary' => '说明客户在沟通 PCBA 定制开发时，建议准备功能需求、供电条件、接口说明和外壳尺寸等资料。',
    'content' => 'PCBA 定制开发前，资料准备越清楚，方案评估和打样效率越高。

## 1. 功能需求
说明产品要实现什么功能，例如检测、显示、报警、通信、控制输出、数据记录等。

## 2. 供电和接口
提供输入电压范围、功耗要求、传感器接口、按键、显示、通信接口和外部连接器要求。

## 3. 尺寸和安装方式
如果已有外壳或结构限制，应提供 PCB 尺寸、固定孔位置、高度限制和接口位置要求。

## 4. 样机和量产要求
说明预计数量、打样周期、测试方法和后续量产计划，方便提前考虑工艺和成本。',
    'title_en' => 'What Materials Are Needed for PCBA Custom Development?',
    'summary_en' => 'Function requirements, power conditions, interface descriptions, enclosure dimensions, and production plans.',
    'content_en' => 'Before PCBA custom development, clear preparation improves evaluation and prototyping efficiency.

## 1. Function requirements
Describe what the product needs to do, such as detection, display, alarm, communication, control output, and data recording.

## 2. Power and interfaces
Provide input voltage range, power requirements, sensor interfaces, keys, display, communication interfaces, and connector requirements.

## 3. Size and installation
If an enclosure already exists, provide PCB size, mounting holes, height limits, and connector position requirements.

## 4. Prototype and production requirements
Describe estimated quantity, prototype schedule, test method, and production plan so process and cost can be considered early.',
    'cover_url' => '',
    'published_at' => '2026-05-25',
    'sort_order' => 10,
    'is_enabled' => 1,
    'created_at' => '2026-05-25 15:54:13',
    'updated_at' => '2026-05-25 15:54:13',
  ),
);
